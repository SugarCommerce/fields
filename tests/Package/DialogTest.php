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

	public function test_the_module_imports_only_its_questions_and_links_its_stylesheet(): void {
		$root   = dirname( __DIR__, 2 );
		$module = (string) file_get_contents( $root . '/assets/js/dialog.js' );

		// Nothing by id: the one file beside it, which a build takes alone.
		preg_match_all( "/^(?:import .*|\\}) from '([^']+)';$/m", $module, $from );

		$this->assertSame( [ './dialog/ask.js' ], array_values( array_unique( $from[1] ) ) );
		$this->assertStringContainsString( "new URL( '../css/dialog.css', import.meta.url )", $module );
		$this->assertStringNotContainsString( 'import.meta', (string) file_get_contents( $root . '/assets/js/dialog/ask.js' ) );
		$this->assertFileExists( $root . '/assets/css/dialog.css' );
	}

	public function test_a_build_depends_on_its_stylesheet_as_a_classic_style(): void {
		$GLOBALS['fk_registered']['styles'] = [];

		$this->assertSame( 'sugarcommerce-dialog', Dialog::style() );
		$this->assertStringEndsWith( '/assets/css/dialog.css', $GLOBALS['fk_registered']['styles']['sugarcommerce-dialog'][0] );
	}
}
