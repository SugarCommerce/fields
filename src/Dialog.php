<?php
/**
 * The Dialog Module
 *
 * @package SugarCommerce\Fields
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license GPL2+
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields;

use SugarCommerce\Plugin\Assets as PackageAssets;

/**
 * Asking in the page rather than with the browser's confirm(), prompt() and alert(),
 * as a script module with no dependencies (assets/js/dialog.js): `ask()`,
 * a promise of yes or no; `askFor()`, of what was typed or null;
 * `askBefore( element, options )`, a form or a button that asks before it
 * goes; `askOnClick( root, selector, options )`, every one a selector
 * matches; `tell()`, something said with only an OK, for alert(). A native modal `<dialog>`, its stylesheet (assets/css/dialog.css)
 * linked by the module. Any script module imports it by its id:
 *
 *     Dialog::register();
 *     wp_register_script_module( 'my-plugin-devices', $url, [ Dialog::id() ] );
 *
 *     // In the module:
 *     import { askBefore } from 'sugarcommerce-dialog';
 *
 * A classic script built with the questions in it (the field kit's, from
 * assets/js/dialog/ask.js) links no stylesheet: it depends on style().
 * @since 1.0.0
 */
final class Dialog {

	/**
	 * The module's id for this copy of the package: `sugarcommerce-dialog`
	 * unprefixed, so two plugins' prefixed copies register two.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function id(): string {
		return PackageAssets::handle( __NAMESPACE__, 'dialog' );
	}

	/**
	 * Register the module, once. Safe to call on every request; it costs
	 * nothing until a module that imports it is enqueued.
	 *
	 * @return string Its id.
	 * @since 1.0.0
	 */
	public static function register(): string {
		$id  = self::id();
		$url = PackageAssets::url( __FILE__, 'js/dialog.js' );

		if ( null !== $url && function_exists( 'wp_register_script_module' ) ) {
			$path = PackageAssets::path( __FILE__, 'js/dialog.js' );

			wp_register_script_module( $id, $url, [], null !== $path && is_file( $path ) ? (string) filemtime( $path ) : false );
		}

		return $id;
	}

	/**
	 * Register the stylesheet as a classic style for a classic
	 * script built with the questions in it to depend on: the module links
	 * it by itself, a build does not.
	 *
	 * @return string Its handle (the module's id).
	 * @since 1.0.0
	 */
	public static function style(): string {
		$handle = self::id();

		// WordPress keeps the first registration of a handle.
		PackageAssets::register_style( $handle, __FILE__, 'css/dialog.css' );

		return $handle;
	}
}
