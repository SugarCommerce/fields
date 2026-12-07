<?php
/**
 * WYSIWYG Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Text;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Contracts\AdminOnly;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\MergeTags;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * The core visual editor.
 *
 * @since 1.0.0
 */
final class WysiwygType extends AbstractType implements AdminOnly {

	/**
	 * Config defaults.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function defaults(): array {
		return [
			'rows'       => 10,
			'media_buttons' => true,
			'teeny'      => false,
		];
	}

	/**
	 * Render the editor.
	 *
	 * wp_editor() echoes and cannot be told not to, so it is buffered. The
	 * editor id must be a bare lowercase identifier — TinyMCE rejects the
	 * bracketed names nested fields produce — so the real name is carried on
	 * a separate hidden-safe attribute via textarea_name.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$editor_id = preg_replace( '/[^a-z0-9_]/', '', strtolower( $field->input_id() ) ) ?: 'fieldkiteditor';
		$tags      = MergeTags::resolve( $field->get( 'tags', [] ) );
		$modal_id  = $editor_id . '_tags';

		// wp_editor() fires `media_buttons` for its own toolbar and offers no
		// other way in, so the Add Tag button is added for the duration of
		// this one call and removed straight after. A filter left attached
		// would put the button on every editor on the screen, including ones
		// with no tags registered.
		$add_button = static function ( $current ) use ( $editor_id, $modal_id, $tags ) {
			if ( $current !== $editor_id || [] === $tags ) {
				return;
			}

			echo MergeTags::button( $editor_id, $modal_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as it is built.
		};

		add_action( 'media_buttons', $add_button, 20 );

		// The theme's editor styles are written for the block editor, which
		// defines the --wp--preset-- values they lean on. This editor does
		// not: a theme's `::selection { background: var(--wp--preset--color--accent) }`
		// came out transparent here, so text could be selected but not seen
		// to be, and the field looked as if it would not select at all. A
		// field's editor is part of the admin, not a page of the site, so it
		// is drawn in core's own styles -- and anything a plugin added through
		// `mce_css` stays. For this one call, like the button above.
		$theme_styles = function_exists( 'get_editor_stylesheets' ) ? get_editor_stylesheets() : [];
		$core_styles  = static function ( $init, $id = '' ) use ( $editor_id, $theme_styles ) {
			if ( $id !== $editor_id || ! is_array( $init ) || empty( $init['content_css'] ) ) {
				return $init;
			}

			$init['content_css'] = self::without_theme_styles( (string) $init['content_css'], $theme_styles );

			return $init;
		};

		add_filter( 'tiny_mce_before_init', $core_styles, 10, 2 );
		add_filter( 'teeny_mce_before_init', $core_styles, 10, 2 );

		ob_start();

		$settings = [
			'textarea_name' => $field->input_name(),
			'textarea_rows' => (int) $field->get( 'rows', 10 ),
			'media_buttons' => (bool) $field->get( 'media_buttons', true ),
			'teeny'         => (bool) $field->get( 'teeny', false ),
			'editor_class'  => 'field-kit__wysiwyg',
		];

		// A height in pixels, for an editor that starts out of sight. The
		// visual editor sizes itself from the textarea it replaces, and one
		// inside a folded panel measures nothing: it opened three lines
		// tall. Rows cannot say it, a height can.
		if ( (int) $field->get( 'height', 0 ) > 0 ) {
			$settings['editor_height'] = (int) $field->get( 'height' );
		}

		wp_editor( (string) $field->value(), $editor_id, $settings );

		$editor = (string) ob_get_clean();

		remove_action( 'media_buttons', $add_button, 20 );
		remove_filter( 'tiny_mce_before_init', $core_styles, 10 );
		remove_filter( 'teeny_mce_before_init', $core_styles, 10 );

		// wp_editor() builds its own <textarea> and offers no way to put
		// attributes on it, so the accessibility associations the renderer
		// prepared would be lost. They are injected into the markup we
		// buffered ourselves rather than left off the control.
		$carry = new Attributes();

		foreach ( [ 'aria-describedby', 'aria-required', 'aria-invalid', 'required' ] as $name ) {
			$carry->set_if( $attributes->has( $name ), $name, $attributes->get( $name ) );
		}

		$extra = $carry->render();

		if ( '' !== $extra ) {
			$editor = (string) preg_replace(
				'/<textarea\b/',
				'<textarea' . $extra,
				$editor,
				1
			);
		}

		// What the script needs to start the editor itself, where nothing
		// else will: markup that arrived after the page loaded -- a panel
		// fetched over REST -- comes without the settings wp_editor() prints
		// in the footer, so its visual editor and its Code toolbar never
		// start.
		$start = new Attributes();
		$start->set( 'class', 'field-kit__wysiwyg-wrap' );
		$start->set( 'data-field-id', $field->input_id() );
		$start->set( 'data-editor', $editor_id );
		$start->set_if( (bool) $field->get( 'teeny', false ), 'data-teeny', '1' );
		$start->set_if( (int) $field->get( 'height', 0 ) > 0, 'data-height', (string) (int) $field->get( 'height', 0 ) );

		return sprintf(
			'<div%s>%s%s</div>',
			$start->render(),
			$editor,
			MergeTags::modal( $modal_id, $tags )
		);
	}

	/**
	 * A TinyMCE `content_css` list without the theme's editor stylesheets.
	 *
	 * Core adds them as get_editor_stylesheets() gives them, a comma in a
	 * URL written %2C, so they are taken out by the same spelling.
	 *
	 * @param string   $css   Comma-separated stylesheet URLs.
	 * @param string[] $theme The theme's editor stylesheets.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function without_theme_styles( string $css, array $theme ): string {
		$theme = array_map(
			static fn( $url ) => str_replace( ',', '%2C', (string) $url ),
			$theme
		);

		return implode(
			',',
			array_values(
				array_filter(
					array_map( 'trim', explode( ',', $css ) ),
					static fn( $url ) => '' !== $url && ! in_array( $url, $theme, true )
				)
			)
		);
	}

	/**
	 * What one field needs: the editor's scripts, and the media frame when
	 * it has an Add Media button.
	 *
	 * wp_editor() enqueues all of it itself, but only when it runs during
	 * the page. An editor drawn later -- in a panel loaded over REST -- runs
	 * it in a request that prints nothing, so the page has to have asked
	 * for the editor up front.
	 *
	 * @param array<string, mixed> $config The field's configuration.
	 *
	 * @return array{scripts: string[], styles: string[], editor: bool}
	 * @since 1.6.0
	 */
	public function dependencies_for( array $config ): array {
		$media = (bool) ( $config['media_buttons'] ?? true );

		return [
			'scripts' => $media ? [ 'media-upload', 'media-views' ] : [],
			'styles'  => [],
			'editor'  => true,
		];
	}

	/**
	 * Coerce a submitted value.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): string {
		return wp_kses_post( $this->scalar( $value ) );
	}

	/**
	 * The configuration keys this type reads.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge(
			parent::config_keys(),
			[ 'height', 'media_buttons', 'rows', 'tags', 'teeny' ]
		);
	}
}
