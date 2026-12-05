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
	 * What it said last time is shown until it is pressed again, with when
	 * as a quiet line of its own; with nothing to show, nothing is drawn.
	 */
	public function test_the_last_result_is_shown_once_with_its_note(): void {
		$button = static fn( array $config ): string => ( new Renderer() )->render(
			new Field( 'check', ( new Registry() )->get( 'action_button' ), $config + [
				'label' => 'Check',
				'action' => 'check',
			] )
		);

		$html = $button(
			[
				'result' => static fn(): array => [
					'message' => 'Connected to Drum Hits (test mode).',
					'tone'    => 'warning',
					'note'    => 'Checked 5 minutes ago.',
				],
			]
		);

		$this->assertStringContainsString( '<span class="field-kit__action-status field-kit__status--warning" aria-live="polite">Connected to Drum Hits (test mode).</span>', $html );
		$this->assertStringContainsString( '<span class="field-kit__action-note">Checked 5 minutes ago.</span>', $html );
		$this->assertSame( 1, substr_count( $html, 'Connected to Drum Hits' ) );

		$this->assertStringContainsString( '<span class="field-kit__action-status" aria-live="polite"></span><span class="field-kit__action-note" hidden></span>', $button( [] ) );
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
