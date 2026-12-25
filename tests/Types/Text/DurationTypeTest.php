<?php
/**
 * A length of time, typed as a number and a unit and kept as one number.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Text;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use SugarCommerce\Fields\Types\Text\DurationType;

/**
 * What it keeps, and how it is shown again.
 */
final class DurationTypeTest extends TestCase {

	/**
	 * A field.
	 *
	 * @param array<string, mixed> $config Configuration.
	 * @param mixed                $value  Value.
	 *
	 * @return Field
	 */
	private function field( array $config = [], mixed $value = null ): Field {
		$type = ( new Registry() )->get( 'duration' );

		return new Field( 'demo', $type, array_merge( $type->defaults(), [
			'label' => 'Demo',
			'input_name' => 'demo',
		], $config ), $value );
	}

	private function sanitize( mixed $value, array $config = [] ): int|string {
		$field = $this->field( $config );

		return $field->type()->sanitize( $value, $field );
	}

	private function render( array $config = [], mixed $value = null ): string {
		return ( new Renderer() )->render( $this->field( $config, $value ) );
	}

	/**
	 * What is typed, and what is kept.
	 *
	 * @return array<string, array{0: int, 1: string, 2: string, 3: int}>
	 */
	public static function lengths(): array {
		return [
			'days' => [ 10, 'day', 'day', 10 ],
			'weeks' => [ 2, 'week', 'day', 14 ],
			'a month' => [ 1, 'month', 'day', 30 ],
			'three months' => [ 3, 'month', 'day', 91 ],
			'a year' => [ 1, 'year', 'day', 365 ],
			'hours of minutes' => [ 2, 'hour', 'minute', 120 ],
			'days of hours' => [ 2, 'day', 'hour', 48 ],
			'years of months' => [ 2, 'year', 'month', 24 ],
		];
	}

	#[DataProvider( 'lengths' )]
	public function test_it_is_kept_as_one_number_and_shown_as_it_was_typed( int $value, string $in, string $unit, int $kept ): void {
		$typed = [
			'value' => (string) $value,
			'unit' => $in,
		];

		$this->assertSame( $kept, $this->sanitize( $typed, [ 'unit' => $unit ] ) );
		$this->assertSame( [
			'value' => $value,
			'unit' => $in,
		], DurationType::parts( $kept, $unit ) );

		$html = $this->render( [ 'unit' => $unit ], $kept );
		$this->assertStringContainsString( 'value="' . $value . '"', $html );
		$this->assertMatchesRegularExpression( '/<option value="' . $in . '"[^>]* selected>/', $html );
	}

	public function test_every_number_of_days_comes_back_as_itself(): void {
		foreach ( range( 1, 4000 ) as $days ) {
			$parts = DurationType::parts( $days );

			$this->assertSame( $days, DurationType::count( $parts['value'], $parts['unit'] ), (string) $days );
		}
	}

	public function test_a_number_already_kept_is_left_as_it_is(): void {
		$this->assertSame( 14, $this->sanitize( 14 ) );
		$this->assertSame( 14, $this->sanitize( '14' ) );
		$this->assertSame( 0, $this->sanitize( [
			'value' => '0',
			'unit' => 'week',
		] ) );
	}

	public function test_nothing_typed_is_nothing_whatever_the_unit_says(): void {
		$this->assertSame( '', $this->sanitize( [
			'value' => '',
			'unit' => 'month',
		] ) );
		$this->assertSame( '', $this->sanitize( [
			'value' => 'soon',
			'unit' => 'day',
		] ) );
		$this->assertSame( '', $this->sanitize( null ) );
		$this->assertSame( 'soon', DurationType::read( [
			'value' => 'soon',
			'unit' => 'day',
		] ), 'For whoever says what is wrong with it.' );
	}

	public function test_its_limits_are_in_its_own_unit(): void {
		$year = [
			'value' => 2,
			'unit' => 'year',
		];

		$this->assertSame( 365, $this->sanitize( $year, [ 'max' => 365 ] ) );
		$this->assertSame( 5, $this->sanitize( 1, [ 'min' => 5 ] ) );
		$this->assertSame( 0, $this->sanitize( -3 ) );

		$html = $this->render( [
			'min' => 5,
			'max' => 365,
		] );
		$this->assertStringContainsString( 'min="1"', $html );
		$this->assertStringNotContainsString( 'max="', $html, 'A browser would hold 2 months to 365 of them.' );
	}

	public function test_only_what_is_offered_is_offered_and_never_a_smaller_unit(): void {
		$html = $this->render( [
			'unit' => 'days',
			'units' => [ 'hour', 'day', 'week' ],
		], 30 );

		$this->assertSame( 2, substr_count( $html, '<option' ) );
		$this->assertStringContainsString( 'value="30"', $html, 'A month, where months are not offered.' );
		$this->assertMatchesRegularExpression( '/<option value="day" data-one="day" selected>Days/', $html );
	}

	public function test_an_empty_box_starts_where_it_is_told_and_says_what_empty_means(): void {
		$html = $this->render( [
			'unit_default' => 'month',
			'placeholder' => 'Never',
		] );

		$this->assertMatchesRegularExpression( '/<option value="month"[^>]* selected>/', $html );
		$this->assertStringContainsString( 'placeholder="Never"', $html );
	}

	public function test_none_at_all_is_an_empty_box_where_that_says_something(): void {
		$this->assertStringContainsString( 'value="" ', $this->render( [ 'placeholder' => 'Never' ], 0 ) );
		$this->assertStringContainsString( 'value="0"', $this->render( [], 0 ) );
	}

	#[RunInSeparateProcess]
	public function test_drawing_it_gives_the_field_nothing_unknown(): void {
		define( 'WP_DEBUG', true );

		$GLOBALS['fk_doing_it_wrong'] = [];

		$this->render( [ 'max' => 365 ], 14 );

		$this->assertSame( [], $GLOBALS['fk_doing_it_wrong'] );
	}

	public function test_it_is_said_in_words(): void {
		$this->assertSame( '2 weeks', DurationType::words( 14 ) );
		$this->assertSame( '1 month', DurationType::words( 30 ) );
		$this->assertSame( '10 days', DurationType::words( 10 ) );
		$this->assertSame( '1 hour', DurationType::words( 60, 'minutes' ) );
	}

	public function test_a_reader_is_told_a_whole_number(): void {
		$field = $this->field( [ 'max' => 365 ] );

		$this->assertSame( [
			'type' => 'integer',
			'minimum' => 0,
			'maximum' => 365,
		], $field->type()->schema( $field ) );
	}
}
