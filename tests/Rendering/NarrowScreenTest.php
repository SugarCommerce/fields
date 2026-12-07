<?php
/**
 * Narrow screen tests.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Rendering;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * At 390px the post screen, the profile screen and quick edit scrolled
 * sideways, and core's own versions of those screens did not.
 *
 * Every one of those screens sizes a box to its contents before it knows how
 * wide it is -- a form-table cell, the flex row quick edit is drawn in -- so
 * the question that matters is how narrow a field can go, not how wide it is
 * drawn. Two answers were wrong. A card group answered 564px, because auto-fit
 * counted three columns from a bare 45rem cap. A text, URL or email input
 * answered 400px, because core's regular-text is a fixed 25em and a max-width
 * caps what is drawn, not what is asked for.
 *
 * Neither is visible in the markup and neither raises, so the rules are
 * pinned here. The fix in both is a percentage, which is what lets a browser
 * treat the box as shrinkable while it measures.
 */
final class NarrowScreenTest extends TestCase {

	/**
	 * The stylesheet with its comments removed.
	 *
	 * @return string
	 */
	private function css(): string {
		return (string) preg_replace(
			'#/\*.*?\*/#s',
			'',
			(string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/field-kit.css' )
		);
	}

	/**
	 * Render a field.
	 *
	 * @param string $type Type id.
	 *
	 * @return string
	 */
	private function render( string $type ): string {
		$field = new Field(
			'value',
			( new Registry() )->get( $type ),
			[
				'label' => 'Value',
				'input_name' => 'value',
			],
			null
		);

		return ( new Renderer() )->render( $field );
	}

	/**
	 * A grid that counts its own columns never counts them from a fixed cap.
	 *
	 * The general form of the card bug: auto-fit and auto-fill take a definite
	 * max-width as the room they have when the width itself is not known yet,
	 * so a cap of 45rem is three 180px columns of min-content in any cell that
	 * sizes itself to what is in it.
	 *
	 * @return void
	 */
	public function test_a_self_counting_grid_has_no_fixed_cap(): void {
		preg_match_all( '/([^{}]+)\{([^{}]*repeat\(\s*auto-(?:fit|fill)[^{}]*)\}/', $this->css(), $rules, PREG_SET_ORDER );

		$this->assertNotEmpty( $rules );

		$cards = false;

		foreach ( $rules as [ , $selector, $body ] ) {
			$cards = $cards || str_contains( $selector, '.field-kit__cards' );

			if ( ! preg_match( '/(?:^|;|\s)max-(?:width|inline-size)\s*:\s*([^;]+)/', $body, $cap ) ) {
				continue;
			}

			$this->assertStringContainsString(
				'%',
				$cap[1],
				trim( $selector ) . ' counts its columns from a fixed max-width; it holds a table cell at that many columns.'
			);
		}

		$this->assertTrue( $cards, 'The card grid no longer counts its own columns; revisit this test.' );

		// Nor from a cap set on it in a rule of its own.
		preg_match_all( '/([^{}]*\.field-kit__cards(?![\w-])[^{}]*)\{([^{}]*)\}/', $this->css(), $caps, PREG_SET_ORDER );

		foreach ( $caps as [ , $selector, $body ] ) {
			if ( preg_match( '/(?:^|;|\s)max-(?:width|inline-size)\s*:\s*([^;]+)/', $body, $cap ) ) {
				$this->assertStringContainsString( '%', $cap[1], trim( $selector ) . ' caps the card grid at a fixed width.' );
			}
		}
	}

	/**
	 * A field's own text input can be narrower than core's 25em.
	 *
	 * @return void
	 */
	public function test_a_plain_input_can_shrink_below_core_width(): void {
		preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $this->css(), $rules, PREG_SET_ORDER );

		$width = null;

		foreach ( $rules as [ , $selector, $body ] ) {
			if ( ! preg_match( '/\.field-kit__field\)?\s*>\s*\.regular-text\s*$/', trim( $selector ) ) ) {
				continue;
			}

			if ( preg_match( '/(?:^|;|\s)width\s*:\s*([^;]+)/', $body, $match ) ) {
				$width = trim( $match[1] );
			}
		}

		$this->assertNotNull( $width, 'No rule sizes a field\'s own regular-text input.' );
		$this->assertStringContainsString( '%', $width, 'A fixed width holds quick edit at 400px on a phone.' );
		$this->assertStringContainsString( '25em', $width, 'The input no longer stops at core\'s width where it fits.' );

		// And the selector reaches the inputs it was written for: each plain
		// input is the field wrapper's own child, not inside a composite.
		foreach ( [ 'text', 'url', 'email' ] as $type ) {
			$this->assertMatchesRegularExpression(
				'#<div class="field-kit__field[^"]*"[^>]*>(?:\s*<label[^>]*>.*?</label>)?\s*<input[^>]*class="regular-text#s',
				$this->render( $type ),
				"The {$type} input is not the wrapper's own child, so the shrink rule misses it."
			);
		}
	}

	/**
	 * A rule that widens every child to fill a phone never widens a label
	 * kept for screen readers.
	 *
	 * Core's .screen-reader-text is one pixel wide and absolutely placed. A
	 * composite's `> * { width: 100% }` beat its width, so the amount field's
	 * hidden "Unit" label became as wide as the screen, starting where it
	 * stood, and the page scrolled sideways at 390px.
	 *
	 * @return void
	 */
	public function test_a_fill_rule_spares_screen_reader_labels(): void {
		preg_match_all( '/([^{}]+)\{([^{}]*\bwidth:\s*100%[^{}]*)\}/', $this->css(), $rules, PREG_SET_ORDER );

		$checked = 0;

		foreach ( $rules as $rule ) {
			foreach ( explode( ',', $rule[1] ) as $selector ) {
				$selector = trim( $selector );

				if ( ! preg_match( '/>\s*(\*|:not\(\.screen-reader-text\))$/', $selector ) ) {
					continue;
				}

				++$checked;

				$this->assertStringEndsWith( ':not(.screen-reader-text)', $selector, $selector . ' widens a screen-reader-only label too.' );
			}
		}

		$this->assertGreaterThanOrEqual( 4, $checked, 'The phone fill rules were not found.' );

		// The amount field is the one that has such a label as a child.
		$this->assertStringContainsString( 'field-kit__sub-label screen-reader-text', $this->render( 'amount_type' ) );
	}

	/**
	 * On a phone a composite fills the line even though its own rule comes
	 * later in the file.
	 *
	 * The phone rule and each composite's own rule have the same weight, so
	 * the later one wins. Written above them, the phone rule lost: the amount
	 * field stayed as narrow as its number box at 390px.
	 *
	 * @return void
	 */
	public function test_a_phone_composite_rule_comes_after_its_own_rule(): void {
		$css = $this->css();

		foreach (
			[
				'.field-kit__amount {'                                => 'display: flex',
				'.field-kit__code-generator {'                        => 'width: 100%',
				'.field-kit__clipboard .field-kit__clipboard-value {' => 'min-width: 0',
				'.field-kit__amount input[type="number"].field-kit__amount-value {' => 'width: 100%',
			] as $base => $wanted
		) {
			$own = strpos( $css, "\n" . $base );

			$this->assertNotFalse( $own, $base . ' is not in the stylesheet.' );

			preg_match_all( '/@media screen and \(max-width: 782px\) \{(.*?)\n\}/s', $css, $blocks, PREG_OFFSET_CAPTURE );

			$found = false;

			foreach ( $blocks[1] as [ $body, $offset ] ) {
				$selector = rtrim( $base, ' {' );

				if ( $offset > $own && str_contains( $body, $selector ) && preg_match( '/' . preg_quote( $selector, '/' ) . '[^{]*\{[^}]*' . preg_quote( $wanted, '/' ) . '/', $body ) ) {
					$found = true;
				}
			}

			$this->assertTrue( $found, 'No phone rule after ' . $base . ' sets ' . $wanted . '.' );
		}
	}

	/**
	 * On a phone an amount and its unit stay one row: the number takes the
	 * room, the unit is as wide as its choice. Stacked, they were one box
	 * twice the height of the field beside it.
	 *
	 * @return void
	 */
	public function test_an_amount_stays_a_row_on_a_phone(): void {
		preg_match_all( '/@media screen and \(max-width: 782px\) \{(.*?)\n\}/s', $this->css(), $blocks );

		$phone = implode( "\n", $blocks[1] );

		preg_match_all( '/([^{}]+)\{([^{}]*flex-direction:\s*column[^{}]*)\}/', $phone, $columns, PREG_SET_ORDER );

		foreach ( $columns as [ , $selector ] ) {
			foreach ( explode( ',', $selector ) as $one ) {
				$this->assertNotSame( '.field-kit__amount', trim( $one ), 'An amount is stacked into a column on a phone.' );
			}
		}

		$this->assertMatchesRegularExpression( '/\.field-kit__amount select\.field-kit__amount-unit[^{]*\{[^}]*flex:\s*none[^}]*width:\s*auto/', $phone );
		$this->assertMatchesRegularExpression( '/\.field-kit__amount input\[type="number"\]\.field-kit__amount-value\s*\{[^}]*flex:\s*1 1 auto/', $phone );
	}
}
