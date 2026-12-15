<?php
/**
 * A select whose options are asked of the server as another field changes.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Choice;

use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * `options_from` hands the script the field it follows, the address to ask
 * and the name the value is sent under (assets/js/fields/choices/options-from.js).
 * The list is the server's, so a saved choice is kept as it is: drawn as
 * an option of its own until the list arrives, and stored without being
 * checked against an allow-list the page never had.
 */
final class OptionsFromTest extends TestCase {

	/**
	 * A price select following a product.
	 *
	 * @param array<string, mixed> $from Its `options_from`.
	 *
	 * @return Field
	 */
	private function field( array $from ): Field {
		return new Field(
			'price_id',
			( new Registry() )->get( 'select' ),
			[
				'label'        => 'Price option',
				'input_name'   => 'items[0][price_id]',
				'empty_label'  => 'Single price',
				'options_from' => $from,
			],
			null
		);
	}

	/**
	 * The data the script reads off a select.
	 *
	 * @param string $html Rendered markup.
	 *
	 * @return array<string, mixed>
	 */
	private function data( string $html ): array {
		preg_match( '#data-options-from="([^"]*)"#', $html, $match );

		return (array) json_decode( html_entity_decode( $match[1] ?? '' ), true );
	}

	public function test_an_ability_is_asked_with_the_value_as_its_input(): void {
		$html = ( new Renderer() )->render(
			$this->field(
				[
					'field'   => 'product',
					'ability' => 'edd-conditional-fees/list-prices',
					'waiting' => 'Choose a product first',
				]
			)->with_value( '2' )
		);

		$this->assertSame(
			[
				'field'   => 'product',
				'url'     => 'https://example.test/wp-json/wp-abilities/v1/abilities/edd-conditional-fees/list-prices/run',
				'key'     => 'input[product]',
				'waiting' => 'Choose a product first',
			],
			$this->data( $html )
		);

		// Kept until the list arrives, and posted as it is without a script.
		$this->assertMatchesRegularExpression( '#<option value="2" selected>2</option>#', $html );
	}

	public function test_a_route_is_asked_with_the_value_under_its_param(): void {
		$data = $this->data(
			( new Renderer() )->render(
				$this->field(
					[
						'field' => 'product',
						'path'  => '/shop/v1/prices',
						'param' => 'id',
					]
				)
			)
		);

		$this->assertSame( 'https://example.test/wp-json/shop/v1/prices', $data['url'] );
		$this->assertSame( 'id', $data['key'] );
		$this->assertSame( '', $data['waiting'] );
	}

	public function test_without_a_field_or_an_address_it_says_nothing(): void {
		foreach ( [ [ 'path' => '/shop/v1/prices' ], [ 'field' => 'product' ] ] as $from ) {
			$this->assertStringNotContainsString( 'data-options-from', ( new Renderer() )->render( $this->field( $from ) ) );
		}
	}

	public function test_the_choice_is_kept_without_an_allow_list(): void {
		$context = new ArrayContext();
		$set     = new FieldSet(
			[
				'price_id' => [
					'type'         => 'select',
					'label'        => 'Price option',
					'options_from' => [
						'field'   => 'product',
						'ability' => 'shop/prices',
					],
				],
			],
			$context,
			''
		);

		$set->save( [ 'price_id' => '3' ] );

		$this->assertSame( '3', $context->values()['price_id'] ?? null );
	}
}
