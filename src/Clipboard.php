<?php
/**
 * The Clipboard Module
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
 * Putting text on the clipboard, as a script module with no dependencies
 * (assets/js/clipboard.js): `copyText( text )`, a promise of whether it was
 * copied, by the clipboard API or the older way where the page is not
 * secure; and `selectText( element )`, for copying by hand where neither
 * would. The field kit's copy buttons are built from it; any other script
 * module imports it by its id:
 *
 *     Clipboard::register();
 *     wp_register_script_module( 'my-plugin-keys', $url, [ Clipboard::id() ] );
 *
 *     // In the module:
 *     import { copyText } from 'sugarcommerce-clipboard';
 *
 * @since 1.0.0
 */
final class Clipboard {

	/**
	 * The module's id for this copy of the package: `sugarcommerce-clipboard`
	 * unprefixed, so two plugins' prefixed copies register two.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function id(): string {
		return PackageAssets::handle( __NAMESPACE__, 'clipboard' );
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
		$url = PackageAssets::url( __FILE__, 'js/clipboard.js' );

		if ( null !== $url && function_exists( 'wp_register_script_module' ) ) {
			$path = PackageAssets::path( __FILE__, 'js/clipboard.js' );

			wp_register_script_module( $id, $url, [], null !== $path && is_file( $path ) ? (string) filemtime( $path ) : false );
		}

		return $id;
	}
}
