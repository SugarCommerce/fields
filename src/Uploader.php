<?php
/**
 * The Uploader
 *
 * @package SugarCommerce\Fields
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license GPL2+
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields;

use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Plugin\Assets as PackageAssets;

/**
 * A file uploader any form can use, in the admin or on a storefront: drop,
 * paste or browse; a tile for each file with its preview, its progress, its
 * error and a way to take it off; a count against the limit; everything said
 * to a screen reader. A buyer's photos with a review, say.
 *
 *     echo Uploader::markup( [
 *         'name'      => 'photos[]',
 *         'label'     => __( 'Add photos', 'my-plugin' ),
 *         'accept'    => [ 'image/jpeg', 'image/png', 'image/webp' ],
 *         'max_files' => 4,
 *         'max_size'  => 8 * MB_IN_BYTES,
 *     ] );
 *
 * markup() enqueues the script (assets/build/uploader.js, a classic script
 * built from assets/js/uploader.js) and the stylesheet (assets/css/
 * uploader.css) under one handle, id(), and the box carries it
 * (`data-sugarcommerce-uploader="{handle}"`). The script sets up the boxes
 * of its own copy of the kit, and publishes into that copy's registry
 * entry: `window.SugarCommerceFields[ handle ].uploader.get( box )` is a
 * box's API, `.init( root )` sets up boxes added later. See the script's
 * header.
 * What is checked in the browser -- the type, the size, how many -- is a
 * courtesy; the route that takes the files checks them again.
 *
 * The stylesheet is neutral, the text colour mixed for lines and tints, so
 * a theme styles it as it likes; every class is `sugarcommerce-uploader*`.
 *
 * @since 1.0.0
 */
final class Uploader {

	/**
	 * The script's and the stylesheet's handle for this copy of the package.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function id(): string {
		return PackageAssets::handle( __NAMESPACE__, 'uploader' );
	}

	/**
	 * The script and the stylesheet, registered once.
	 *
	 * @return string The handle.
	 * @since 1.0.0
	 */
	public static function register(): string {
		$handle = self::id();

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			PackageAssets::register_built_script( $handle, __FILE__, 'uploader' );
			PackageAssets::register_style( $handle, __FILE__, 'css/uploader.css' );
		}

		return $handle;
	}

	/**
	 * An uploader, drawn, with its script and stylesheet enqueued.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string   $id        The file input's id. Default a new one.
	 *     @type string   $name      The file input's name. Default `files`.
	 *     @type string   $label     The box's words. Default "Add files".
	 *     @type string   $hint      Under them.
	 *     @type string   $browse    The button's words. Default "Browse".
	 *     @type string[] $accept    MIME types taken; every type when empty.
	 *     @type int      $max_files How many at most. Default 1.
	 *     @type int      $max_size  Bytes each, at most. Default the server's limit.
	 *     @type string   $endpoint  Where to send each file at once; '' to leave it to the form.
	 *     @type string   $field     The field each file is sent as. Default `file`.
	 *     @type array    $existing  Files already there: `id`, `url`, `name`.
	 *     @type string   $class     More classes for the box.
	 * }
	 *
	 * @return string The markup, escaped.
	 * @since 1.0.0
	 */
	public static function markup( array $args = [] ): string {
		$handle = self::register();

		wp_enqueue_script( $handle );
		wp_enqueue_style( $handle );

		$id        = (string) ( $args['id'] ?? wp_unique_id( 'sugarcommerce-uploader-' ) );
		$max_files = max( 1, (int) ( $args['max_files'] ?? 1 ) );
		$max_size  = max( 1, (int) ( $args['max_size'] ?? wp_max_upload_size() ) );
		$accept    = implode( ',', array_filter( array_map( 'trim', array_map( 'strval', (array) ( $args['accept'] ?? [] ) ) ) ) );
		$existing  = array_values( array_filter( (array) ( $args['existing'] ?? [] ), 'is_array' ) );
		$classes   = trim( 'sugarcommerce-uploader ' . (string) ( $args['class'] ?? '' ) );

		return sprintf(
			'<div class="%1$s" data-sugarcommerce-uploader="%17$s" data-max-files="%2$d" data-max-size="%3$d" data-accept="%4$s" data-endpoint="%5$s" data-field="%6$s" data-existing="%7$s" data-messages="%8$s" data-remove-icon="%9$s">'
			. '<div class="sugarcommerce-uploader__zone" data-sugarcommerce-uploader-zone>'
			. '%10$s'
			. '<p class="sugarcommerce-uploader__text"><span class="sugarcommerce-uploader__label" id="%11$s-label">%12$s</span> <span class="sugarcommerce-uploader__hint">%13$s</span></p>'
			. '<button type="button" class="sugarcommerce-uploader__browse" data-sugarcommerce-uploader-browse aria-describedby="%11$s-count">%14$s</button>'
			. '<input type="file" class="sugarcommerce-uploader__input" id="%11$s" name="%15$s" accept="%4$s" aria-labelledby="%11$s-label"%16$s data-sugarcommerce-uploader-input>'
			. '</div>'
			. '<ul class="sugarcommerce-uploader__tiles" data-sugarcommerce-uploader-tiles></ul>'
			. '<p class="sugarcommerce-uploader__count" id="%11$s-count" data-sugarcommerce-uploader-count></p>'
			. '<p class="screen-reader-text" role="status" aria-live="polite" data-sugarcommerce-uploader-status></p>'
			. '</div>',
			esc_attr( $classes ),
			$max_files,
			$max_size,
			esc_attr( $accept ),
			esc_url( (string) ( $args['endpoint'] ?? '' ) ),
			esc_attr( (string) ( $args['field'] ?? 'file' ) ),
			esc_attr( (string) wp_json_encode( $existing ) ),
			esc_attr( (string) wp_json_encode( self::messages( $max_files, $max_size ) ) ),
			esc_attr( Glyphs::get( 'close', [ 'size' => 14 ] ) ),
			Glyphs::get(
				'upload',
				[
					'size'  => 24,
					'class' => 'sugarcommerce-uploader__icon',
				]
			),
			esc_attr( $id ),
			esc_html( (string) ( $args['label'] ?? __( 'Add files', 'sugarcommerce' ) ) ),
			esc_html( (string) ( $args['hint'] ?? __( 'Drag them here, paste, or browse.', 'sugarcommerce' ) ) ),
			esc_html( (string) ( $args['browse'] ?? __( 'Browse', 'sugarcommerce' ) ) ),
			esc_attr( (string) ( $args['name'] ?? 'files' ) ),
			$max_files > 1 ? ' multiple' : '',
			esc_attr( $handle )
		);
	}

	/**
	 * What the script says, in the site's language.
	 *
	 * @param int $max_files How many at most.
	 * @param int $max_size  Bytes each, at most.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function messages( int $max_files, int $max_size ): array {
		return [
			/* translators: 1: how many files there are; 2: how many there can be. */
			'count'     => __( '%1$s of %2$s', 'sugarcommerce' ),
			/* translators: %s: a file's name. */
			'remove'    => __( 'Remove %s', 'sugarcommerce' ),
			/* translators: %s: a file size, such as 8 MB. */
			'too_big'   => sprintf( __( 'Too big: %s at most.', 'sugarcommerce' ), size_format( $max_size ) ),
			'wrong'     => __( 'Not a type that can be added here.', 'sugarcommerce' ),
			/* translators: %s: how many files there can be. */
			'too_many'  => sprintf( _n( 'Only %s file can be added.', 'Only %s files can be added.', $max_files, 'sugarcommerce' ), number_format_i18n( $max_files ) ),
			/* translators: %s: a file's name. */
			'uploading' => __( 'Uploading %s', 'sugarcommerce' ),
			/* translators: %s: a file's name. */
			'done'      => __( '%s added', 'sugarcommerce' ),
			/* translators: %s: a file's name. */
			'removed'   => __( '%s removed', 'sugarcommerce' ),
			'failed'    => __( 'It could not be added. Please try again.', 'sugarcommerce' ),
			'drop'      => __( 'Drop to add', 'sugarcommerce' ),
		];
	}
}
