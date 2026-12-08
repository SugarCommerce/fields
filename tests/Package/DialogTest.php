<?php
/**
 * The dialog module.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Package;

use SugarCommerce\Fields\Dialog;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/stubs/Assets.php';

/**
 * Registered as a script module with nothing it depends on, under an id a
 * page's own module imports it by; the file imports nothing and links its
 * stylesheet from beside it, which is there.
 */
final class DialogTest extends TestCase {

	public function test_it_is_a_module_with_no_dependencies(): void {
		$GLOBALS['fk_registered']['modules'] = [];

		$this->assertSame( 'sugarcommerce-dialog', Dialog::register() );
		$this->assertSame( 'sugarcommerce-dialog', Dialog::id() );

		[ $src, $deps, $ver ] = $GLOBALS['fk_registered']['modules']['sugarcommerce-dialog'];

		$this->assertStringEndsWith( '/assets/js/dialog.js', $src );
		$this->assertSame( [], $deps );
		$this->assertMatchesRegularExpression( '/^\d+$/', (string) $ver );
	}

	public function test_the_file_imports_nothing_and_its_stylesheet_is_there(): void {
		$module = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/dialog.js' );

		$this->assertDoesNotMatchRegularExpression( '/^\s*import\s/m', $module );
		$this->assertStringContainsString( "new URL( '../css/dialog.css', import.meta.url )", $module );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/css/dialog.css' );
	}
}
