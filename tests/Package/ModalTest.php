<?php
/**
 * The modal module.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Package;

use SugarCommerce\Fields\Modal;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/stubs/Assets.php';

/**
 * Registered as a script module with nothing it depends on, under the id a
 * page's own module imports it by, and served as it is written: it imports
 * nothing, so there is nothing to build.
 */
final class ModalTest extends TestCase {

	public function test_it_is_a_module_with_no_dependencies(): void {
		$GLOBALS['fk_registered']['modules'] = [];

		$this->assertSame( 'sugarcommerce-modal', Modal::register() );
		$this->assertSame( 'sugarcommerce-modal', Modal::id() );

		[ $src, $deps, $ver ] = $GLOBALS['fk_registered']['modules']['sugarcommerce-modal'];

		$this->assertStringEndsWith( '/assets/js/modal.js', $src );
		$this->assertSame( [], $deps );
		$this->assertMatchesRegularExpression( '/^\d+$/', (string) $ver );
	}

	public function test_the_file_imports_nothing_and_says_what_it_offers(): void {
		$module = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/modal.js' );

		$this->assertDoesNotMatchRegularExpression( '/^\s*import\s/m', $module );

		foreach ( [ 'openModal', 'closeModal', 'tabStops', 'keepFocusIn', 'swipeDown' ] as $name ) {
			$this->assertStringContainsString( 'export function ' . $name, $module );
		}
	}
}
