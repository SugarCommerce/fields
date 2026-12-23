<?php
/**
 * A value to copy.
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
 * One line is an input. Several are a textarea, whose line breaks are
 * copied with the rest.
 */
final class ClipboardFieldTest extends TestCase {

	/**
	 * Draw one.
	 *
	 * @param array<string, mixed> $config Its settings.
	 * @param string               $value  Its value.
	 *
	 * @return string
	 */
	private function draw( array $config, string $value ): string {
		return ( new Renderer() )->render( new Field( 'key', ( new Registry() )->get( 'clipboard' ), $config + [ 'label' => 'Key' ], $value ) );
	}

	/**
	 * As it always was.
	 */
	public function test_one_line_is_an_input(): void {
		$html = $this->draw( [], 'https://example.test/hook' );

		$this->assertMatchesRegularExpression( '#<input[^>]*readonly[^>]*type="text"[^>]*value="https://example.test/hook"#', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
	}

	/**
	 * Line breaks kept, and nothing in it read as markup.
	 */
	public function test_several_lines_keep_their_breaks(): void {
		$html = $this->draw( [ 'rows' => 3 ], "-----BEGIN-----\nabc<b>\n-----END-----" );

		$this->assertMatchesRegularExpression( '#<textarea[^>]*readonly[^>]*rows="3"[^>]*>-----BEGIN-----\nabc&lt;b&gt;\n-----END-----</textarea>#', $html );
		$this->assertStringContainsString( 'field-kit__clipboard-copy', $html );
		$this->assertStringNotContainsString( '<input', $html );
	}
}
