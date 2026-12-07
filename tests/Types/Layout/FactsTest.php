<?php
/**
 * The facts type.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Layout;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Icons;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * How something works, as sections of short rows: what each part of a row
 * draws, a callout, chips folded and not, what is left out, and that every
 * word is text.
 */
final class FactsTest extends TestCase {

	protected function setUp(): void {
		Icons::reset();
	}

	/**
	 * A facts field, drawn.
	 *
	 * @param mixed $sections Its sections.
	 *
	 * @return string
	 */
	private function render( mixed $sections ): string {
		$type  = ( new Registry() )->get( 'facts' );
		$field = new Field( 'how', $type, array_merge( $type->defaults(), [
			'label' => 'How it works',
			'sections' => $sections,
		] ), null );

		return ( new Renderer() )->render( $field );
	}

	public function test_a_row_is_an_icon_a_title_and_a_sentence_under_a_heading(): void {
		$html = $this->render(
			[
				[
					'title' => 'Subscriptions',
					'rows'  => [
						[
							'icon'  => 'heroicons-outline:x-circle',
							'title' => 'Cancelling',
							'text'  => 'Stops straight away.',
						],
					],
				],
			]
		);

		$this->assertStringContainsString( '<div class="field-kit__facts"><section class="field-kit__facts-section"><h3 class="field-kit__facts-heading">Subscriptions</h3><ul class="field-kit__facts-rows" role="list">', $html );
		$this->assertMatchesRegularExpression( '#<li class="field-kit__fact"><span class="field-kit__fact-icon"><svg [^>]*class="sugarcommerce-icon"[^>]*aria-hidden="true"#', $html );
		$this->assertStringContainsString( '<div class="field-kit__fact-body"><strong class="field-kit__fact-title">Cancelling</strong><p class="field-kit__fact-text">Stops straight away.</p></div></li>', $html );

		// Drawn and stores nothing: no label of its own, no control.
		$this->assertStringNotContainsString( 'How it works', $html );
		$this->assertStringNotContainsString( '<input', $html );
		$this->assertFalse( ( new Registry() )->get( 'facts' )->stores_value() );
	}

	public function test_a_callout_is_tinted_says_its_tone_and_falls_back_to_the_tones_icon(): void {
		$html = $this->render(
			[
				[
					'rows' => [
						[
							'tone'  => 'warning',
							'title' => 'Subscriptions are off',
							'text'  => 'Switch on cards.',
							'link'  => [
								'url' => 'https://example.test/dashboard',
								'label' => 'Open dashboard',
								'external' => true,
							],
						],
						[
							'tone' => 'loud',
							'text' => 'Not a tone.',
						],
					],
				],
			]
		);

		$this->assertStringContainsString( '<li class="field-kit__fact field-kit__fact--callout field-kit__fact--warning">', $html );
		$this->assertStringContainsString( '<span class="screen-reader-text">Warning: </span>', $html );
		// The kit's own warning glyph, given no icon.
		$this->assertStringContainsString( Icons::svg( 'heroicons-outline:exclamation-triangle', [
			'size' => 18,
			'class' => 'sugarcommerce-icon',
		] ), $html );
		$this->assertStringContainsString( '<p class="field-kit__fact-text">Switch on cards. <a class="field-kit__fact-link" href="https://example.test/dashboard" target="_blank" rel="noopener noreferrer">Open dashboard<span class="screen-reader-text"> (opens in a new tab)</span></a></p>', $html );

		// An unknown tone is a plain line: no icon, no tint.
		$this->assertStringContainsString( '<li class="field-kit__fact field-kit__fact--plain"><div class="field-kit__fact-body"><p class="field-kit__fact-text">Not a tone.</p></div></li>', $html );
	}

	public function test_chips_are_a_list_and_fold_behind_show_all_when_asked(): void {
		$html = $this->render(
			[
				[
					'rows' => [
						[ 'chips' => [ 'Card', 'Klarna', '', [ 'not text' ] ] ],
						[
							'title' => '3 currencies',
							'chips' => [ 'EUR', 'GBP', 'USD' ],
							'fold'  => true,
						],
						[
							'chips' => [ 'A' ],
							'fold'  => 'See them',
						],
					],
				],
			]
		);

		$this->assertStringContainsString( '<ul class="field-kit__chips" role="list"><li class="field-kit__chip">Card</li><li class="field-kit__chip">Klarna</li></ul>', $html );
		$this->assertStringContainsString( '<details class="field-kit__facts-fold"><summary>Show all</summary><ul class="field-kit__chips" role="list"><li class="field-kit__chip">EUR</li><li class="field-kit__chip">GBP</li><li class="field-kit__chip">USD</li></ul></details>', $html );
		$this->assertStringContainsString( '<summary>See them</summary>', $html );
	}

	public function test_every_word_is_text_and_a_link_is_only_a_safe_url(): void {
		$html = $this->render(
			[
				[
					'title' => '<b>Heading</b>',
					'rows'  => [
						[
							'title' => '<script>alert(1)</script>',
							'text'  => 'Fish & <i>chips</i>',
							'chips' => [ '<img src=x onerror=alert(1)>' ],
							'link'  => [
								'url' => 'javascript:alert(1)',
								'label' => 'Go',
							],
						],
						[
							'text' => 'Plain link.',
							'link' => [
								'url' => 'https://example.test/?a=1&b="2"',
								'label' => '<em>Here</em>',
							],
						],
					],
				],
			]
		);

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( '<b>', $html );
		$this->assertStringNotContainsString( '<i>', $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringContainsString( '&lt;script&gt;alert(1)&lt;/script&gt;', $html );
		$this->assertStringContainsString( 'Fish &amp; &lt;i&gt;chips&lt;/i&gt;', $html );
		$this->assertStringContainsString( '&lt;b&gt;Heading&lt;/b&gt;', $html );

		// A link with no safe address is left out; one in this tab has no target.
		$this->assertStringNotContainsString( '>Go</a>', $html );
		$this->assertMatchesRegularExpression( '#<a class="field-kit__fact-link" href="https://example\.test/\?a=1&(amp;|\#038;)b=[^"]*">&lt;em&gt;Here&lt;/em&gt;</a>#', $html );
	}

	public function test_sections_can_be_asked_for_when_drawn_and_empty_ones_are_left_out(): void {
		$asked = 0;
		$html  = $this->render(
			static function () use ( &$asked ): array {
				++$asked;

				return [
					[
						'title' => 'Nothing',
						'rows'  => [ [ 'icon' => 'heroicons-outline:clock' ], 'not a row' ],
					],
					[
						'title' => 'Something',
						'rows'  => [ [ 'text' => 'Said.' ] ],
					],
				];
			}
		);

		$this->assertSame( 1, $asked );
		$this->assertStringNotContainsString( 'Nothing', $html );
		$this->assertStringContainsString( 'Something', $html );
		$this->assertStringNotContainsString( 'clock', $html );

		// A string is never called: it is not a list of sections.
		$this->assertStringNotContainsString( 'field-kit__facts"', $this->render( 'phpinfo' ) );
		$this->assertStringNotContainsString( 'field-kit__facts"', $this->render( [] ) );
	}
}
