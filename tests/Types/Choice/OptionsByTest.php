<?php
/**
 * A select whose options follow another field.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Choice;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * `options_by` draws the list given, and hands the script the field it
 * follows and that field's lists (assets/js/fields/choices/options-by.js).
 */
final class OptionsByTest extends TestCase {

	public function test_a_select_says_which_field_it_follows_and_its_lists(): void {
		$field = new Field(
			'region',
			( new Registry() )->get( 'enhanced_select' ),
			[
				'label'      => 'Region',
				'input_name' => 'region',
				'creatable'  => true,
				'options'    => [ 'eu-west-2' => 'London' ],
				'options_by' => [
					'field'   => 'provider',
					'options' => [
						'aws' => [ 'eu-west-2' => 'London' ],
						'do'  => [ 'nyc3' => 'New York' ],
					],
				],
			],
			null
		);

		$html = ( new Renderer() )->render( $field->with_value( 'eu-west-2' ) );

		$this->assertStringContainsString( 'data-options-by="provider"', $html );
		$this->assertStringContainsString( 'data-options="{&quot;aws&quot;:{&quot;eu-west-2&quot;:&quot;London&quot;},&quot;do&quot;:{&quot;nyc3&quot;:&quot;New York&quot;}}"', $html );
		$this->assertMatchesRegularExpression( '#<option value="eu-west-2"[^>]*selected[^>]*>London</option>#', $html );
	}

	public function test_a_select_without_it_says_nothing(): void {
		$field = new Field(
			'plain',
			( new Registry() )->get( 'select' ),
			[
				'label'      => 'Plain',
				'input_name' => 'plain',
				'options'    => [ 'a' => 'A' ],
			],
			null
		);

		$this->assertStringNotContainsString( 'data-options-by', ( new Renderer() )->render( $field->with_value( 'a' ) ) );
	}
}
