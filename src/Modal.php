<?php
/**
 * The Modal Module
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
 * A panel over the page -- a drawer, a sheet, a chooser -- as a script
 * module with no dependencies (assets/js/modal.js): `openModal( dialog,
 * options )` shows a `<dialog>` as a modal with the keyboard in it, a
 * click on its backdrop or its close button shutting it and the keyboard
 * going back where it was; `closeModal()`; `tabStops()` and
 * `keepFocusIn()`, Tab kept inside a panel that is not a modal (a
 * popover); `swipeDown()`, a phone's sheet pulled down to close. Any script
 * module imports it by its id:
 *
 *     Modal::register();
 *     wp_register_script_module( 'my-plugin-drawer', $url, [ Modal::id() ] );
 *
 *     // In the module:
 *     import { openModal } from 'sugarcommerce-modal';
 *
 * @since 1.0.0
 */
final class Modal {

	/**
	 * The module's id for this copy of the package: `sugarcommerce-modal`
	 * unprefixed, so two plugins' prefixed copies register two.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function id(): string {
		return PackageAssets::handle( __NAMESPACE__, 'modal' );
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
		$url = PackageAssets::url( __FILE__, 'js/modal.js' );

		if ( null !== $url && function_exists( 'wp_register_script_module' ) ) {
			$path = PackageAssets::path( __FILE__, 'js/modal.js' );

			wp_register_script_module( $id, $url, [], null !== $path && is_file( $path ) ? (string) filemtime( $path ) : false );
		}

		return $id;
	}
}
