<?php
/**
 * The money field in minor units.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Composite;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * A `minor` field keeps minor units, draws them in the currency's decimals,
 * and refuses an amount the currency cannot hold rather than cutting it
 * down to one nobody typed.
 */
final class MoneyMinorTest extends TestCase {

	public function test_typed_money_is_stored_in_minor_units(): void {
		[ $type, $field ] = $this->field( 'USD' );

		$this->assertSame( 4999, $type->sanitize( '49.99', $field ) );
		$this->assertSame( 199900, $type->sanitize( '$1,999.00', $field ) );
		$this->assertSame( 500, $type->sanitize( '5', $field ) );
		$this->assertSame( '', $type->sanitize( '', $field ) );
	}

	/**
	 * How many minor units a major one holds is the currency's.
	 */
	public function test_the_currency_decides_the_decimals(): void {
		[ $yen_type, $yen ] = $this->field( 'JPY' );
		[ $bhd_type, $bhd ] = $this->field( 'BHD' );

		$this->assertSame( 1000, $yen_type->sanitize( '1000', $yen ) );
		$this->assertSame( 1500, $bhd_type->sanitize( '1.5', $bhd ) );
	}

	/**
	 * A stored value written again -- a whole-set write hands back what it
	 * read -- is minor units already. Read as typed it would be a hundred
	 * times larger every time anything else was saved.
	 */
	public function test_an_integer_is_minor_units_already(): void {
		[ $type, $field ] = $this->field( 'GBP' );

		$this->assertSame( 4900, $type->sanitize( 4900, $field ) );
		$this->assertSame( 4900, $type->sanitize( $type->sanitize( '49', $field ), $field ) );
	}

	public function test_an_amount_finer_than_the_currency_is_refused(): void {
		[ $type, $field ] = $this->field( 'USD' );

		$value = $type->sanitize( '49.999', $field );

		$this->assertSame( '49.999', $value );
		$this->assertSame( 'USD amounts have at most 2 decimal places.', $type->validate( $value, $field ) );

		[ $yen_type, $yen ] = $this->field( 'JPY' );

		$this->assertSame( 'JPY amounts are whole numbers, with no decimal places.', $yen_type->validate( $yen_type->sanitize( '100.5', $yen ), $yen ) );
	}

	public function test_an_amount_too_large_to_hold_is_refused(): void {
		[ $type, $field ] = $this->field( 'USD' );

		$this->assertSame( 'That amount is too large.', $type->validate( $type->sanitize( '99999999999999999999', $field ), $field ) );
	}

	public function test_min_and_max_are_minor_units(): void {
		[ $type, $field ] = $this->field(
			'GBP',
			[
				'min' => 100,
				'max' => 50000,
			]
		);

		$this->assertStringContainsString( '1.00', $type->validate( 99, $field ) );
		$this->assertStringContainsString( 'or more', $type->validate( 99, $field ) );
		$this->assertStringContainsString( '500.00', $type->validate( 50001, $field ) );
		$this->assertSame( '', $type->validate( 100, $field ) );
		$this->assertSame( '', $type->validate( 50000, $field ) );
	}

	/**
	 * An optional amount left empty is not wrong.
	 */
	public function test_nothing_typed_passes(): void {
		[ $type, $field ] = $this->field( 'GBP', [ 'min' => 100 ] );

		$this->assertSame( '', $type->validate( '', $field ) );
	}

	/**
	 * Minor units drawn in the currency's decimals, with its symbol.
	 */
	public function test_it_draws_minor_units_as_the_currency_writes_them(): void {
		[ , $field ] = $this->field( 'GBP' );

		$html = ( new Renderer() )->render( $field->with_value( 4900 ) );

		$this->assertStringContainsString( 'value="49.00"', $html );
		$this->assertStringContainsString( '£', $html );

		[ , $yen ] = $this->field( 'JPY' );

		$this->assertStringContainsString( 'value="1000"', ( new Renderer() )->render( $yen->with_value( 1000 ) ) );
	}

	/**
	 * A refused amount is drawn again as it was typed, beside its message.
	 */
	public function test_a_refused_amount_is_drawn_as_typed(): void {
		[ , $field ] = $this->field( 'USD' );

		$this->assertStringContainsString( 'value="49.999"', ( new Renderer() )->render( $field->with_value( '49.999' ) ) );
	}

	/**
	 * A currency that follows a setting is asked when it is wanted.
	 */
	public function test_the_currency_can_be_worked_out_when_wanted(): void {
		$asked = 0;

		[ $type, $field ] = $this->field( 'GBP', [
			'currency' => static function () use ( &$asked ): string {
						++$asked;

						return 'JPY';
					},
		] );

		$this->assertSame( 0, $asked );
		$this->assertSame( 1000, $type->sanitize( '1000', $field ) );
		$this->assertStringContainsString( '¥', ( new Renderer() )->render( $field->with_value( 1000 ) ) );
		$this->assertGreaterThan( 0, $asked );
	}

	public function test_its_schema_is_an_integer_of_minor_units(): void {
		[ $type, $field ] = $this->field(
			'GBP',
			[
				'min' => 0,
				'max' => 100,
			]
		);

		$this->assertSame(
			[
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 100,
			],
			$type->schema( $field )
		);
	}

	/**
	 * A money field.
	 *
	 * @param string               $currency ISO code.
	 * @param array<string, mixed> $config   More configuration.
	 *
	 * @return array{0: \SugarCommerce\Fields\Contracts\FieldType, 1: Field}
	 */
	private function field( string $currency, array $config = [] ): array {
		$type = ( new Registry() )->get( 'money' );

		return [
			$type,
			new Field(
				'amount',
				$type,
				array_merge(
					[
						'label'      => 'Amount',
						'input_name' => 'amount',
						'minor'      => true,
						'currency'   => $currency,
					],
					$config
				),
				null
			),
		];
	}
}
