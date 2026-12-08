<?php
/**
 * The clipboard module.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Package;

use SugarCommerce\Fields\Clipboard;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/stubs/Assets.php';

/**
 * Registered as a script module with nothing it depends on, under an id
 * a page's own module imports it by, the file it points at being the one
 * the field kit's copy buttons are built from.
 */
final class ClipboardTest extends TestCase {

	public function test_it_is_a_module_with_no_dependencies(): void {
		$GLOBALS['fk_registered']['modules'] = [];

		$this->assertSame( 'sugarcommerce-clipboard', Clipboard::register() );
		$this->assertSame( 'sugarcommerce-clipboard', Clipboard::id() );

		[ $src, $deps, $ver ] = $GLOBALS['fk_registered']['modules']['sugarcommerce-clipboard'];

		$this->assertStringEndsWith( '/assets/js/clipboard.js', $src );
		$this->assertSame( [], $deps );
		$this->assertMatchesRegularExpression( '/^\d+$/', (string) $ver );
	}

	public function test_the_file_imports_nothing_and_the_buttons_use_it(): void {
		$module = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/clipboard.js' );

		$this->assertDoesNotMatchRegularExpression( '/^\s*import\s/m', $module );
		$this->assertStringContainsString( 'export function copyText', $module );
		$this->assertStringContainsString(
			"import { copyText } from '../../clipboard';",
			(string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/fields/actions/copy-button.js' )
		);
	}
}
