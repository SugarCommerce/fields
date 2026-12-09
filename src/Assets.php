<?php
/**
 * Asset Registration
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields;

use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\Utils\Runtime;
use SugarCommerce\Plugin\Assets as PackageAssets;

/**
 * Registers the script and the stylesheets.
 *
 * Handles are derived, and the configuration is published into a registry
 * keyed by handle rather than to a bare global: two plugins each bundling a
 * Strauss-prefixed copy load two copies of this script, and a shared global
 * would leave whichever localised last owning the REST URL and nonce for
 * both.
 *
 * Where the files are, and their URL, is SugarCommerce\Plugin\Assets's
 * job -- the family's one resolver, which finds this package in a plugin's
 * vendor folder, a Strauss copy, a theme or a symlinked plugin. What stays
 * here is what is this package's own: the handles, the script's dependencies
 * and configuration, and code editors.
 *
 * @since 1.0.0
 */
final class Assets {

	/**
	 * Whether registration has run.
	 *
	 * @var bool
	 */
	private static bool $registered = false;

	/**
	 * Register the script and stylesheet.
	 *
	 * Registers rather than enqueues: a field set asks for what it needs, so
	 * a screen with no fields on it loads nothing.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function register(): void {
		if ( self::$registered ) {
			return;
		}

		self::$registered = true;

		$handle = Runtime::handle();

		// No wp_style_add_data( $handle, 'rtl', 'replace' ): the sheet is
		// written with logical properties — margin-inline-start rather than
		// margin-left — so the one file serves both directions and there is
		// no second one to point core at.
		// Each file is versioned by its own modification time, so a
		// stylesheet-only change is not served from the cache under the
		// script's version.
		// The controls the engine draws itself -- a rating, an address, a
		// dimension -- look the same in wp-admin and on a storefront, so their
		// rules are one sheet both of the others load first.
		// The look of the kit's questions -- an action button's, the guard's
		// -- which the script carries without the module's own link.
		PackageAssets::register_style( Runtime::handle( 'controls' ), __FILE__, 'css/fields-controls.css', [ Dialog::style() ] );
		PackageAssets::register_style( $handle, __FILE__, 'css/field-kit.css', [ Runtime::handle( 'controls' ) ] );

		// The storefront's: spacing, focus and the error colour, and the
		// controls the engine draws itself, with type and colour left to the
		// theme. Nothing of wp-admin's.
		PackageAssets::register_style( Runtime::handle( 'front' ), __FILE__, 'css/fields-front.css', [ Runtime::handle( 'controls' ) ] );

		// The script, from its build (assets/build/field-kit.js, from
		// assets/js): its manifest names what it imports -- wp-api-fetch, which
		// carries the REST requests, so a nonce that ran out while the screen
		// was open is renewed rather than answered with a 403, and
		// wp-dom-ready. No jquery: the one jQuery plugin it drives, core's
		// colour picker, is a field's own dependency (ColorType), and
		// depend_on() puts a screen's before the kit. In the footer.
		PackageAssets::register_built_script( $handle, __FILE__, 'field-kit' );

		wp_add_inline_script(
			$handle,
			sprintf(
				'window.SugarCommerceFields=window.SugarCommerceFields||{};window.SugarCommerceFields[%s]=%s;',
				wp_json_encode( $handle ),
				wp_json_encode( $this->config() )
			),
			'before'
		);
	}

	/**
	 * Load what a public form needs: the script, the front-end stylesheet
	 * and the fields' own scripts, and not wp-admin's stylesheet.
	 *
	 * @param array{scripts?: string[], styles?: string[], code_editors?: string[], editor?: bool} $dependencies What the fields need.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function enqueue_front( array $dependencies = [] ): void {
		$this->register();

		foreach ( $dependencies['scripts'] ?? [] as $script ) {
			wp_enqueue_script( $script );
		}

		$this->depend_on( $dependencies['scripts'] ?? [] );

		wp_enqueue_style( Runtime::handle( 'front' ) );
		wp_enqueue_script( Runtime::handle() );
	}

	/**
	 * Load what a set of fields needs inside wp-admin.
	 *
	 * @param array{scripts?: string[], styles?: string[], code_editors?: string[], editor?: bool} $dependencies What the fields need.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function enqueue( array $dependencies = [] ): void {
		$this->register();

		foreach ( $dependencies['styles'] ?? [] as $style ) {
			wp_enqueue_style( $style );
		}

		foreach ( $dependencies['scripts'] ?? [] as $script ) {
			wp_enqueue_script( $script );
		}

		$this->enqueue_code_editors( $dependencies['code_editors'] ?? [] );

		// The visual editor's scripts and the settings its script starts an
		// editor from. wp_editor() asks for these itself while it renders on
		// the page; one rendered later, in a panel fetched over REST, cannot.
		if ( ! empty( $dependencies['editor'] ) ) {
			wp_enqueue_editor();
		}

		// Whatever this screen's fields need has to load first, so it is
		// added to the kit's own dependencies rather than merely enqueued
		// alongside. Enqueue order is not load order — WordPress resolves
		// that from dependencies — and the kit was running before jQuery and
		// the colour picker for exactly this reason.
		$this->depend_on( $dependencies['scripts'] ?? [] );

		wp_enqueue_style( Runtime::handle() );
		wp_enqueue_script( Runtime::handle() );

		// The media frame needs its templates printed, which enqueueing the
		// script alone does not do.
		if ( in_array( 'media-views', $dependencies['scripts'] ?? [], true ) ) {
			wp_enqueue_media();
		}
	}

	/**
	 * Make the kit's script load after the handles it drives.
	 *
	 * @param string[] $handles Script handles this screen needs.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function depend_on( array $handles ): void {
		$script = wp_scripts()->query( Runtime::handle(), 'registered' );

		if ( ! $script ) {
			return;
		}

		// wp_enqueue_code_editor() registers 'code-editor' itself, so it is
		// added by name rather than being something a field could declare.
		if ( wp_script_is( 'code-editor', 'enqueued' ) ) {
			$handles[] = 'code-editor';
		}

		$script->deps = array_values( array_unique( array_merge( $script->deps, $handles ) ) );
	}

	/**
	 * Enqueue a code editor for each language in use.
	 *
	 * wp_enqueue_code_editor() enqueues CodeMirror with the right mode and
	 * linter and returns the settings its initialiser needs, so the settings
	 * are passed through to the script keyed by language.
	 *
	 * It returns false when the current user has turned syntax highlighting
	 * off in their profile. That is a preference, not a failure: the field
	 * stays a plain textarea, which is why the control was never anything
	 * else underneath.
	 *
	 * @param string[] $types Mime types to prepare.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function enqueue_code_editors( array $types ): void {
		$settings = [];

		foreach ( $types as $type ) {
			$resolved = wp_enqueue_code_editor( [ 'type' => $type ] );

			if ( false !== $resolved ) {
				$settings[ $type ] = $resolved;
			}
		}

		if ( [] === $settings ) {
			return;
		}

		wp_add_inline_script(
			Runtime::handle(),
			sprintf(
				'window.SugarCommerceFields=window.SugarCommerceFields||{};'
				. 'window.SugarCommerceFields[%1$s]=window.SugarCommerceFields[%1$s]||{};'
				. 'window.SugarCommerceFields[%1$s].codeEditors=%2$s;',
				wp_json_encode( Runtime::handle() ),
				wp_json_encode( $settings )
			),
			'before'
		);
	}

	/**
	 * The configuration handed to the script.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function config(): array {
		return [
			'restUrl'   => rest_url( Runtime::rest_namespace() . '/' ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),

			// The kit's own icons, drawn, for the controls the script builds.
			'icons'     => Glyphs::markup(),
			'i18n'      => [
				'noResults'        => __( 'No results found.', 'sugarcommerce' ),
				'resultsAvailable' => __( 'results available.', 'sugarcommerce' ),
				'position'         => __( 'Item', 'sugarcommerce' ),
				'sortable'         => __( 'Sortable', 'sugarcommerce' ),
				/* translators: 1: the item's name, 2: its position, 3: how many there are */
				'reorderItem'      => __( 'Reorder %1$s, %2$s of %3$s', 'sugarcommerce' ),
				'rowAdded'         => __( 'Row added.', 'sugarcommerce' ),
				'rowRemoved'       => __( 'Row removed.', 'sugarcommerce' ),
				/* translators: %s: what the row was called, such as "Keys" */
				'rowDeleted'       => __( '%s deleted.', 'sugarcommerce' ),
				'rowDeletedPlain'  => __( 'Deleted.', 'sugarcommerce' ),
				'rowRestored'      => __( 'Put back.', 'sugarcommerce' ),
				'undo'             => __( 'Undo', 'sugarcommerce' ),
				'removeQuestion'   => __( 'Delete it?', 'sugarcommerce' ),
				'removeDelete'     => __( 'Delete', 'sugarcommerce' ),
				'removeCancel'     => __( 'Cancel', 'sugarcommerce' ),
				/* translators: %s: the list it was moved into, such as "Themes and templates" */
				'rowMovedTo'       => __( 'Moved to %s.', 'sugarcommerce' ),
				'rowDuplicated'    => __( 'Row duplicated.', 'sugarcommerce' ),
				/* translators: %d: how many images were added */
				'imagesAdded'      => __( '%d added.', 'sugarcommerce' ),
				'imageRemoved'     => __( 'Image removed.', 'sugarcommerce' ),
				'checkSuccess'     => __( 'Passed:', 'sugarcommerce' ),
				'checkWarning'     => __( 'Warning:', 'sugarcommerce' ),
				'checkError'       => __( 'Problem:', 'sugarcommerce' ),
				'copy'             => __( 'Copy', 'sugarcommerce' ),
				/* translators: %s: what is copied */
				'copyThis'         => __( 'Copy %s', 'sugarcommerce' ),
				'copiedShort'      => __( 'Copied!', 'sugarcommerce' ),
				'copied'           => __( 'Copied to the clipboard.', 'sugarcommerce' ),
				'copyFailed'       => __( 'Could not copy.', 'sugarcommerce' ),
				'addItem'          => __( 'Add', 'sugarcommerce' ),
				'removeItem'       => __( 'Remove', 'sugarcommerce' ),
				/* translators: 1: what was typed, 2: what the field calls a new item, such as "collection" */
				'addAsNew'         => __( 'Add “%1$s” as a new %2$s', 'sugarcommerce' ),
				'newItemNoun'      => __( 'item', 'sugarcommerce' ),
				/* translators: %s: what was typed */
				'adding'           => __( 'Adding “%s”…', 'sugarcommerce' ),
				/* translators: %s: the new item's name */
				'added'            => __( '“%s” added.', 'sugarcommerce' ),
				/* translators: %s: the item's name */
				'addExisting'      => __( '“%s” already exists, so it has been chosen.', 'sugarcommerce' ),
				/* translators: %s: what was typed */
				'addFailed'        => __( '“%s” could not be added.', 'sugarcommerce' ),
				'actionDone'       => __( 'Done.', 'sugarcommerce' ),
				'actionFailed'     => __( 'That did not work.', 'sugarcommerce' ),
				'showPassword'     => __( 'Show password', 'sugarcommerce' ),
				'hidePassword'     => __( 'Hide password', 'sugarcommerce' ),
				'unsavedChanges'   => __( 'Unsaved changes', 'sugarcommerce' ),
				'changed'          => __( 'Changed', 'sugarcommerce' ),
				'requiredWord'     => __( '(required)', 'sugarcommerce' ),
				'leaveTitle'       => __( 'Leave without saving?', 'sugarcommerce' ),
				'leaveChanges'     => __( 'You have changes that have not been saved. They will be lost.', 'sugarcommerce' ),
				'leave'            => __( 'Leave', 'sugarcommerce' ),
				'stay'             => __( 'Stay', 'sugarcommerce' ),
				'cancel'           => __( 'Cancel', 'sugarcommerce' ),
				'actionGo'         => __( 'Go ahead', 'sugarcommerce' ),
				/* translators: 1: characters typed, 2: the most allowed */
				'countOf'          => __( '%1$d of %2$d characters', 'sugarcommerce' ),
				/* translators: 1: characters typed, 2: the length to aim for */
				'countSuggested'   => __( '%1$d of %2$d characters suggested', 'sugarcommerce' ),
				/* translators: 1: characters typed, 2: the length to aim for, 3: the most allowed */
				'countUpTo'        => __( '%1$d of %2$d characters suggested, %3$d at most', 'sugarcommerce' ),
				'countOver'        => __( 'Over the limit.', 'sugarcommerce' ),
				'countFull'        => __( 'Limit reached.', 'sugarcommerce' ),
				'countSoft'        => __( 'Longer than suggested.', 'sugarcommerce' ),
				'slugChecking'     => __( 'Checking…', 'sugarcommerce' ),
				'slugFree'         => __( 'Available.', 'sugarcommerce' ),
				'finding'          => __( 'Finding…', 'sugarcommerce' ),
				'notFound'         => __( 'That address could not be found.', 'sugarcommerce' ),
				/* translators: %s: an address */
				'found'            => __( 'Found: %s', 'sugarcommerce' ),
				'mapTitle'         => __( 'Map', 'sugarcommerce' ),
				'openMap'          => __( 'Open in OpenStreetMap', 'sugarcommerce' ),
				'selectCountry'    => __( 'Select a country', 'sugarcommerce' ),
				/* translators: 1: what the country calls a postcode, 2: an example */
				'postcodeInvalid'  => __( '%1$s is not in the form used here, such as %2$s.', 'sugarcommerce' ),
				'sending'          => __( 'Sending…', 'sugarcommerce' ),
				'sendFailed'       => __( 'That could not be sent. Please try again.', 'sugarcommerce' ),
				/* translators: %d: how many fields need changing */
				'fieldsNeedChange' => __( '%d fields need changing before this can be sent:', 'sugarcommerce' ),
				'fieldNeedsChange' => __( '1 field needs changing before this can be sent:', 'sugarcommerce' ),
				'selectRegion'     => __( 'Select a region', 'sugarcommerce' ),
				'iconTitle'        => __( 'Choose an icon', 'sugarcommerce' ),
				'iconClose'        => __( 'Close', 'sugarcommerce' ),
				'iconSearch'       => __( 'Search icons', 'sugarcommerce' ),
				'iconSets'         => __( 'Icon sets', 'sugarcommerce' ),
				'iconGrid'         => __( 'Icons', 'sugarcommerce' ),
				'iconNone'         => __( 'No icon', 'sugarcommerce' ),
				'iconOutline'      => __( 'Outline', 'sugarcommerce' ),
				'iconSolid'        => __( 'Solid', 'sugarcommerce' ),
				'iconNoMatch'      => __( 'No icons match.', 'sugarcommerce' ),
				'iconMatch'        => __( '1 icon matches.', 'sugarcommerce' ),
				'iconOne'          => __( '1 icon', 'sugarcommerce' ),
				/* translators: %d: how many icons a search found. */
				'iconMatches'      => __( '%d icons match.', 'sugarcommerce' ),
				/* translators: %d: how many icons the set has. */
				'iconCount'        => __( '%d icons', 'sugarcommerce' ),
				'iconFailed'       => __( 'The icons could not be loaded.', 'sugarcommerce' ),
			],
		];
	}
}
