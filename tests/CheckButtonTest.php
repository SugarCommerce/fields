<?php
/**
 * A button that checks what is saved, and a line read when it is drawn.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;

/**
 * An action button's `unsaved` message reaches the page for its script, and
 * a description given as a closure is asked as the field is drawn.
 */
final class CheckButtonTest extends TestCase {

	/**
	 * The message is on the button.
	 */
	public function test_the_unsaved_message_is_on_the_button(): void {
		$field = new Field(
			'check',
			( new Registry() )->get( 'action_button' ),
			[
				'label'   => 'Check',
				'action'  => 'check',
				'unsaved' => 'Save first, then check.',
			]
		);

		$this->assertStringContainsString( 'data-unsaved="Save first, then check."', ( new Renderer() )->render( $field ) );
	}

	/**
	 * A closure is asked when the field is drawn, and not before.
	 */
	public function test_a_description_can_be_asked_when_drawn(): void {
		$asked = 0;
		$field = new Field(
			'key',
			( new Registry() )->get( 'text' ),
			[
				'label'       => 'Key',
				'description' => static function () use ( &$asked ): string {
					++$asked;

					return 'Checked a minute ago.';
				},
			]
		);

		$this->assertSame( 0, $asked );
		$this->assertStringContainsString( 'Checked a minute ago.', ( new Renderer() )->render( $field ) );
		$this->assertGreaterThan( 0, $asked );
	}
}
