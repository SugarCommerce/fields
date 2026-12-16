<?php
/**
 * The character count.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Text;

use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * A limit worth setting is worth showing. The browser stops anyone typing
 * past a maxlength and says nothing about it, so a meta description cut
 * off at 160 characters looks like a keyboard that stopped working.
 *
 * Shown as a bar along the control's bottom edge rather than a number on
 * a line of its own under it, which pushed the description away from the
 * control it describes; said in words in a visually hidden live region the
 * control is described by.
 *
 * The count is rendered with the saved value's length already in it, so
 * the field reads right before the script runs; the script only keeps it
 * moving.
 */
final class CounterTest extends TestCase {

	public function test_nothing_counts_without_a_limit(): void {
		$html = $this->render( 'text', [], 'hello' );

		$this->assertStringNotContainsString( 'data-counter', $html );
		$this->assertStringNotContainsString( 'field-kit__counted', $html );
	}

	public function test_the_bar_starts_at_the_current_length(): void {
		$html = $this->render( 'text', [ 'maxlength' => 200 ], 'Hello' );

		$this->assertStringContainsString( 'maxlength="200"', $html );
		$this->assertStringContainsString( 'style="--field-kit-fill:0.025"', $html );
		$this->assertMatchesRegularExpression( '/<input[^>]*class="[^"]*field-kit__counted/', $html );
		$this->assertStringNotContainsString( 'data-count-state', $html );
	}

	/**
	 * Nothing drawn at nought, and no number on show: the words are for
	 * assistive technology, in a region the control is described by.
	 */
	public function test_the_words_are_for_assistive_technology(): void {
		$html = $this->render( 'text', [
			'maxlength' => 40,
			'description' => 'Shown at checkout.',
		], '' );

		$this->assertStringContainsString( '--field-kit-fill:0"', $html );
		$this->assertStringContainsString(
			'<span class="field-kit__count screen-reader-text" id="demo__count" data-counter aria-live="polite">0 of 40 characters</span>',
			$html
		);
		$this->assertMatchesRegularExpression( '/<input[^>]*aria-describedby="demo__description demo__count"/', $html );
	}

	/**
	 * The description follows the control directly: nothing visible sits
	 * between them.
	 */
	public function test_the_description_sits_under_the_control(): void {
		$html = $this->render( 'text', [
			'maxlength' => 40,
			'description' => 'Shown at checkout.',
		], 'Hi' );

		$this->assertMatchesRegularExpression(
			'/<input[^>]*\/><span class="field-kit__count screen-reader-text"[^>]*>[^<]*<\/span><p[^>]*id="demo__description"/',
			$html
		);
	}

	public function test_characters_are_counted_and_not_bytes(): void {
		$this->assertStringContainsString( '>5 of 10 characters<', $this->render( 'text', [ 'maxlength' => 10 ], 'héllo' ) );
	}

	/**
	 * A postcode has a limit and no use for a count.
	 */
	public function test_it_can_be_turned_off(): void {
		$html = $this->render( 'text', [
			'maxlength' => 8,
			'counter' => false,
		], 'AB1 2CD' );

		$this->assertStringContainsString( 'maxlength="8"', $html );
		$this->assertStringNotContainsString( 'data-counter', $html );
		$this->assertStringNotContainsString( 'field-kit__counted', $html );
		$this->assertStringNotContainsString( '--field-kit-fill', $html );
	}

	public function test_a_textarea_counts_too(): void {
		$html = $this->render( 'textarea', [ 'maxlength' => 500 ], "one\ntwo" );

		$this->assertMatchesRegularExpression(
			'/<textarea[^>]*class="large-text field-kit__textarea field-kit__counted"[^>]*style="--field-kit-fill:0.014"/',
			$html
		);
		$this->assertMatchesRegularExpression(
			'/<\/textarea><span class="field-kit__count screen-reader-text" id="demo__count" data-counter aria-live="polite">7 of 500 characters<\/span>/',
			$html
		);
		$this->assertStringNotContainsString(
			'data-counter',
			$this->render( 'textarea', [
				'maxlength' => 500,
				'counter' => false,
			], 'x' )
		);
	}

	/**
	 * A password never renders its value, so it has nothing to count -- and
	 * a count of the saved secret's length would be a small leak.
	 */
	public function test_a_password_counts_nothing_it_has_not_shown(): void {
		$html = $this->render( 'password', [
			'maxlength' => 64,
			'reveal' => true,
		], 'hunter2' );

		$this->assertStringContainsString( '>0 of 64 characters<', $html );
		$this->assertStringContainsString( '--field-kit-fill:0"', $html );

		// After the whole control, not between the input and its button.
		$this->assertMatchesRegularExpression( '/<\/button><\/span><span class="field-kit__count/', $html );
	}

	/**
	 * The bar warns in the last stretch before the limit and turns to an
	 * error at it -- where the next key does nothing.
	 */
	public function test_the_bar_warns_near_the_limit_and_stops_at_it(): void {
		$this->assertStringNotContainsString( 'data-count-state', $this->render( 'text', [ 'maxlength' => 20 ], str_repeat( 'a', 16 ) ) );

		$near = $this->render( 'text', [ 'maxlength' => 20 ], str_repeat( 'a', 17 ) );

		$this->assertStringContainsString( 'data-count-state="near"', $near );
		$this->assertStringContainsString( '>17 of 20 characters<', $near );

		$full = $this->render( 'text', [ 'maxlength' => 20 ], str_repeat( 'a', 20 ) );

		$this->assertStringContainsString( 'data-count-state="full"', $full );
		$this->assertStringContainsString( '--field-kit-fill:1"', $full );
		$this->assertStringContainsString( '>20 of 20 characters. Limit reached.<', $full );
	}

	/**
	 * The browser stops anyone typing past the limit; it does not truncate
	 * what was saved before the limit was lowered.
	 */
	public function test_a_prefilled_value_over_the_limit_is_marked(): void {
		$html = $this->render( 'text', [ 'maxlength' => 3 ], 'four' );

		$this->assertStringContainsString( 'data-count-state="over"', $html );
		$this->assertStringContainsString( '--field-kit-fill:1"', $html );
		$this->assertStringContainsString( '>4 of 3 characters. Over the limit.<', $html );
		$this->assertStringContainsString(
			'data-count-state="full"',
			$this->render( 'text', [ 'maxlength' => 4 ], 'four' )
		);
	}

	/**
	 * The bar is on the input inside the wrapper, and the words after the
	 * wrapper, where the script looks for them.
	 */
	public function test_it_follows_an_adorned_control(): void {
		$html = $this->render( 'text', [
			'maxlength' => 20,
			'suffix' => 'px',
		], '12' );

		$this->assertMatchesRegularExpression(
			'/adornment--suffix.*<\/span><\/span><span class="field-kit__count/s',
			$html
		);
		$this->assertMatchesRegularExpression( '/aria-describedby="demo__suffix demo__count"/', $html );
	}

	/**
	 * A style of the field's own is kept, and the fill added to it.
	 */
	public function test_a_style_of_its_own_is_kept(): void {
		$field = new Field(
			'demo',
			( new Registry() )->get( 'text' ),
			[
				'label' => 'Demo',
				'input_name' => 'demo',
				'maxlength' => 10,
			],
			null
		);
		$attributes = ( new Renderer() )->control_attributes( $field->with_value( 'abc' ) );

		$attributes->set( 'style', 'color: red;' );

		( new Registry() )->get( 'text' )->render( $field->with_value( 'abc' ), $attributes );

		$this->assertSame( 'color: red;--field-kit-fill:0.3', $attributes->get( 'style' ) );
	}

	/**
	 * A soft limit is a length to aim for: filled towards, warned past,
	 * and never a refusal. Closing in on it is no warning.
	 */
	public function test_a_soft_limit_counts_and_warns(): void {
		$html = $this->render( 'text', [ 'soft_limit' => 5 ], 'abcdef' );

		$this->assertStringContainsString( 'data-soft="5"', $html );
		$this->assertStringContainsString( '>6 of 5 characters suggested. Longer than suggested.<', $html );
		$this->assertStringContainsString( 'data-count-state="soft"', $html );
		$this->assertStringContainsString( '--field-kit-fill:1"', $html );
		$this->assertStringNotContainsString( 'maxlength', $html );
		$this->assertStringNotContainsString( 'data-count-state', $this->render( 'text', [ 'soft_limit' => 6 ], 'abcdef' ) );
	}

	public function test_both_limits_name_each_other(): void {
		$html = $this->render( 'textarea', [
			'soft_limit' => 60,
			'maxlength' => 160,
		], 'abc' );

		$this->assertStringContainsString( '>3 of 60 characters suggested, 160 at most<', $html );
		$this->assertStringContainsString( '--field-kit-fill:0.05"', $html );
		$this->assertStringContainsString(
			'data-count-state="full"',
			$this->render( 'text', [
				'soft_limit' => 2,
				'maxlength' => 3,
			], 'abc' )
		);
		$this->assertStringNotContainsString( 'data-counter', $this->render( 'textarea', [
			'soft_limit' => 60,
			'counter' => false,
		], 'abc' ) );
	}

	/**
	 * The hard limit is the server's too, and the soft one never refuses.
	 */
	public function test_the_hard_limit_is_refused_on_save_and_the_soft_one_is_not(): void {
		$set = new FieldSet(
			[
				'title' => [
					'type' => 'text',
					'label' => 'Title',
					'maxlength' => 5,
					'soft_limit' => 3,
				],
				'blurb' => [
					'type' => 'textarea',
					'label' => 'Blurb',
					'maxlength' => 4,
				],
			],
			new ArrayContext(),
			'c'
		);

		$this->assertSame(
			[
				'title' => 'Title can be at most 5 characters long.',
				'blurb' => 'Blurb can be at most 4 characters long.',
			],
			$set->validate( [
				'title' => 'héllo!',
				'blurb' => "on\ntwo",
			] )
		);
		$this->assertSame( [], $set->validate( [
			'title' => 'héllo',
			'blurb' => 'four',
		] ), 'Characters, not bytes; past soft is fine.' );
	}

	public function test_a_hidden_input_counts_nothing(): void {
		$html = $this->render( 'hidden', [ 'maxlength' => 5 ], 'abc' );

		$this->assertStringNotContainsString( 'data-counter', $html );
		$this->assertStringNotContainsString( 'field-kit__counted', $html );
	}

	/**
	 * Render a field of a type.
	 *
	 * @param string               $type   Type id.
	 * @param array<string, mixed> $config Field configuration.
	 * @param string               $value  Its value.
	 *
	 * @return string
	 */
	private function render( string $type, array $config, string $value ): string {
		$field = new Field(
			'demo',
			( new Registry() )->get( $type ),
			array_merge( [
				'label' => 'Demo',
				'input_name' => 'demo',
			], $config ),
			null
		);

		return ( new Renderer() )->render( $field->with_value( $value ) );
	}
}
