<?php
/**
 * A field whose words follow another field.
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
 * `words_by` draws the field's own words, and hands the script the field
 * it follows and the words for each of its values
 * (assets/js/fields/choices/words-by.js).
 */
final class WordsByTest extends TestCase {

	public function test_a_field_says_which_field_it_follows_and_its_words(): void {
		$field = new Field(
			'access_key',
			( new Registry() )->get( 'text' ),
			[
				'label'       => 'Access key ID',
				'input_name'  => 'access_key',
				'placeholder' => 'AKIA…',
				'words_by'    => [
					'field'       => 'provider',
					'label'       => [
						'aws' => 'Access key ID',
						'b2'  => 'Key ID',
					],
					'placeholder' => [
						'aws' => 'AKIA…',
						'do'  => '',
					],
					'nonsense'    => [ 'aws' => 'x' ],
				],
			],
			null
		);

		$html = ( new Renderer() )->render( $field );

		$this->assertStringContainsString( 'data-words-by="{&quot;field&quot;:&quot;provider&quot;,&quot;label&quot;:{&quot;aws&quot;:&quot;Access key ID&quot;,&quot;b2&quot;:&quot;Key ID&quot;},&quot;placeholder&quot;:{&quot;aws&quot;:&quot;AKIA\\u2026&quot;,&quot;do&quot;:&quot;&quot;}}"', $html );
		$this->assertStringContainsString( 'placeholder="AKIA…"', $html );
		$this->assertStringContainsString( '>Access key ID</label>', $html );
	}

	public function test_a_map_may_name_words_for_every_other_value(): void {
		$field = new Field(
			'postcode',
			( new Registry() )->get( 'text' ),
			[
				'label'      => 'Postcode',
				'input_name' => 'postcode',
				'words_by'   => [
					'field' => 'country',
					'label' => [
						'*'  => 'Postcode',
						'US' => 'ZIP code',
					],
				],
			],
			null
		);

		$this->assertStringContainsString( '{&quot;*&quot;:&quot;Postcode&quot;,&quot;US&quot;:&quot;ZIP code&quot;}', ( new Renderer() )->render( $field ) );
	}

	public function test_a_field_without_it_says_nothing(): void {
		$field = new Field(
			'plain',
			( new Registry() )->get( 'text' ),
			[
				'label'      => 'Plain',
				'input_name' => 'plain',
				'words_by'   => [ 'label' => [ 'a' => 'A' ] ],
			],
			null
		);

		$this->assertStringNotContainsString( 'data-words-by', ( new Renderer() )->render( $field ) );
	}
}
