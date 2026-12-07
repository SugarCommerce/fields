<?php
/**
 * A button that checks what is saved, and a line read when it is drawn.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Actions;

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
	 * A check reports in rows, the block tinted by the worst, an icon and
	 * its word for each, and a value to copy with a Copy button.
	 */
	public function test_a_check_reports_in_rows(): void {
		$html = ( new Renderer() )->render(
			new Field(
				'check',
				( new Registry() )->get( 'action_button' ),
				[
					'label'        => 'Check',
					'button_label' => 'Check connection',
					'action'       => 'check',
					'report'       => 'rows',
					'result'       => [
						'note' => 'Checked 5 minutes ago.',
						'rows' => [
							[
								'tone'   => 'success',
								'label'  => 'Connected',
								'detail' => 'Drum Hits (test mode)',
							],
							[
								'tone'   => 'warning',
								'label'  => 'Webhook',
								'detail' => 'Not reachable here.',
								'code'   => 'stripe listen --forward-to https://shop.local/hook',
							],
						],
					],
				]
			)
		);

		$this->assertStringContainsString( 'field-kit__check field-kit__check--warning"', $html );
		$this->assertStringContainsString( '<div class="field-kit__action-status field-kit__check-result" aria-live="polite"><ul class="field-kit__check-list">', $html );
		$this->assertStringContainsString( '<span class="screen-reader-text">Passed: </span>', $html );
		$this->assertStringContainsString( '<strong class="field-kit__check-label">Webhook</strong> <span class="field-kit__check-detail">Not reachable here.</span>', $html );
		$this->assertStringContainsString( 'data-value="stripe listen --forward-to https://shop.local/hook"><code>stripe listen --forward-to https://shop.local/hook</code>', $html );
		$this->assertStringContainsString( 'field-kit__clipboard-copy', $html );
		$this->assertSame( 2, substr_count( $html, 'class="sugarcommerce-icon' ) );
		$this->assertMatchesRegularExpression( '#<div class="field-kit__check-foot"><button[^>]*>Check connection</button><span class="spinner field-kit__action-spinner"></span><span class="field-kit__action-note">Checked 5 minutes ago.</span></div>#', $html );

		// Nothing found yet: no block, the button alone.
		$bare = ( new Renderer() )->render(
			new Field(
				'check',
				( new Registry() )->get( 'action_button' ),
				[
					'label'  => 'Check',
					'action' => 'check',
					'report' => 'rows',
				]
			)
		);

		$this->assertStringContainsString( '<div class="field-kit__action-wrap field-kit__check"', $bare );
		$this->assertStringContainsString( 'aria-live="polite"></div>', $bare );
	}

	/**
	 * A check's markup is drawn under its rows, filtered, and its region is
	 * hidden when there is none.
	 */
	public function test_a_check_draws_its_html_under_the_rows(): void {
		$draw = static fn( array $result ): string => ( new Renderer() )->render(
			new Field(
				'check',
				( new Registry() )->get( 'action_button' ),
				[
					'label'  => 'Check',
					'action' => 'check',
					'report' => 'rows',
					'result' => $result,
				]
			)
		);

		$html = $draw(
			[
				'rows' => [
					[
						'tone'   => 'warning',
						'label'  => 'Uploads',
						'detail' => 'Not allowed.',
					],
				],
				'html' => '<pre>[ rules ]</pre><button type="button" data-endpoint="https://a.test/x" data-action="fix">Fix it</button><script>alert(1)</script>',
			]
		);

		// Through wp_kses_post() (stubbed here as strip_tags(); WordPress's
		// keeps the button and its data attributes).
		$this->assertMatchesRegularExpression( '#<div class="field-kit__action-preview">[^<]*\[ rules \]#', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '<div class="field-kit__action-preview" hidden></div>', $draw( [ 'rows' => [] ] ) );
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
