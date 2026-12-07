<?php
/**
 * A field drawn bare still shows only when it should.
 *
 * @package SugarCommerce\Fields\Tests
 */

namespace SugarCommerce\Fields\Tests\Types\Layout;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * A message or a heading with nothing to label is drawn without the
 * field's wrapper -- and the wrapper is what carries `show_when`. A
 * message for one choice of a select showed for every choice.
 */
final class BareFieldConditionsTest extends TestCase {

	/**
	 * With a condition: wrapped, and the condition on the wrapper.
	 */
	public function test_a_message_shown_for_one_choice_carries_its_condition(): void {
		$markup = ( new Renderer() )->render( $this->message( [ 'show_when' => [ 'type' => 'country' ] ] ) );

		$this->assertStringStartsWith( '<div class="field-kit__field field-kit__field--message field-kit__field--conditional"', $markup );
		$this->assertStringContainsString( 'data-conditions="[{&quot;field&quot;:&quot;type&quot;,&quot;operator&quot;:&quot;=&quot;,&quot;value&quot;:&quot;country&quot;}]"', $markup );
		$this->assertStringContainsString( 'Only blocked.', $markup );
	}

	/**
	 * Without one: bare, as before.
	 */
	public function test_a_message_always_shown_stays_bare(): void {
		$markup = ( new Renderer() )->render( $this->message() );

		$this->assertStringNotContainsString( 'field-kit__field', $markup );
		$this->assertStringContainsString( 'Only blocked.', $markup );
	}

	/**
	 * A message field.
	 *
	 * @param array<string, mixed> $config More of its configuration.
	 *
	 * @return Field
	 */
	private function message( array $config = [] ): Field {
		return new Field( 'note', ( new Registry() )->get( 'message' ), $config + [ 'message' => 'Only blocked.' ] );
	}
}
