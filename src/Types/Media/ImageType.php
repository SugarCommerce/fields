<?php
/**
 * Image Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Media;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Contracts\Companions;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\Support\Badge;
use SugarCommerce\Fields\Types\AbstractMediaType;
use SugarCommerce\Text\Text;

/**
 * A single image from the media library.
 *
 * With `sizes`, also how big it is drawn: a logo at the top of an email, an
 * icon on a card. The sizes are drawn over the picture -- shown when it is
 * pointed at or tabbed into, and always on a screen without a pointer -- and
 * the picture is redrawn at the height chosen, so what is chosen is seen.
 * The size is stored beside the image, under `size_key`, and not inside it:
 * the image is still an attachment id to everything that reads it.
 *
 *     'logo' => [
 *         'type'         => 'image',
 *         'label'        => __( 'Logo', 'my-plugin' ),
 *         'sizes'        => [
 *             'small'  => [ 'label' => __( 'Small', 'my-plugin' ), 'height' => 32 ],
 *             'medium' => [ 'label' => __( 'Medium', 'my-plugin' ), 'height' => 48 ],
 *             'large'  => 72, // Labelled "Large".
 *         ],
 *         'size_key'     => 'logo_size',  // Where the size is kept; `{key}_size` when left out.
 *         'size_default' => 'medium',     // The first size when left out.
 *         'size_label'   => __( 'Logo size', 'my-plugin' ),
 *     ],
 *
 * @since 1.0.0
 */
final class ImageType extends AbstractMediaType implements Companions {

	/**
	 * The media frame's title.
	 *
	 * @param Field|null $field The field, when there is one: a label of its own
	 *                         wins where the type reads one.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function frame_title( ?Field $field = null ): string {
		return __( 'Choose an image', 'sugarcommerce' );
	}

	/**
	 * The button that opens the picker.
	 *
	 * A field can name its own with `choose_label` -- "Set Product Image"
	 * says what the picture is for, which "Choose Image" cannot. Title Case,
	 * as a button's words are everywhere else in WordPress.
	 *
	 * @param Field|null $field The field, when there is one: a label of its own
	 *                         wins where the type reads one.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function choose_label( ?Field $field = null ): string {
		$own = $field ? (string) $field->get( 'choose_label' ) : '';

		return '' !== $own ? $own : __( 'Choose Image', 'sugarcommerce' );
	}

	/**
	 * A picture in the empty box, so it reads as the place one goes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function choose_icon(): string {
		return Glyphs::get( 'image', [ 'size' => 24 ] );
	}

	/**
	 * The button once there is a picture: it replaces it.
	 *
	 * @param Field|null $field The field, when there is one: a label of its own
	 *                         wins where the type reads one.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function replace_label( ?Field $field = null ): string {
		$own = $field ? (string) $field->get( 'replace_label' ) : '';

		return '' !== $own ? $own : __( 'Replace', 'sugarcommerce' );
	}

	/**
	 * Only images.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function mime_type(): string {
		return 'image';
	}

	/**
	 * Render the thumbnail.
	 *
	 * The alt text comes from the attachment's own alt field, so a decorative
	 * image stays decorative and a described one keeps its description. An
	 * empty preview is not announced at all rather than as "image".
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function render_preview( Field $field ): string {
		$id = absint( $field->value() );

		if ( 0 === $id ) {
			$preview = '<div class="field-kit__media-preview" data-empty="true"></div>';
		} else {
			$size    = (string) $field->get( 'preview_size', 'medium' );
			$alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$preview = sprintf(
				'<div class="field-kit__media-preview">%s</div>',
				wp_get_attachment_image( $id, $size, false, [ 'alt' => $alt ] )
			);
		}

		$sizes = $this->sizes( $field );

		if ( [] === $sizes ) {
			return $preview;
		}

		// The picture and its sizes together, the height on the frame: an
		// image chosen later is drawn at it too, with nothing to redo.
		$current = $this->current_size( $field );

		return sprintf(
			'<div class="field-kit__media-stage" style="--field-kit-media-height:%1$dpx">%2$s%3$s</div>',
			$sizes[ $current ]['height'],
			$preview,
			$this->render_sizes( $field, $sizes, $current )
		);
	}

	/**
	 * The sizes, drawn over the picture: a radio group.
	 *
	 * Real radios, so Tab reaches the chosen one and the arrow keys move
	 * between them, and focus inside them is what shows them. Each says the
	 * height it stands for, for the script that redraws the picture.
	 *
	 * @param Field                                            $field   The field.
	 * @param array<string, array{label: string, height: int}> $sizes   From self::sizes().
	 * @param string                                           $current The size chosen.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_sizes( Field $field, array $sizes, string $current ): string {
		$name    = $this->size_name( $field );
		$options = '';

		foreach ( $sizes as $value => $size ) {
			$input = new Attributes();
			$input->set( 'type', 'radio' );
			$input->set( 'name', $name );
			$input->set( 'value', (string) $value );
			$input->set( 'data-height', (string) $size['height'] );
			$input->add_class( 'field-kit__media-size-input' );
			$input->set_if( (string) $value === $current, 'checked', true );
			$input->set_if( (bool) $field->get( 'disabled' ) || Badge::locks( $field ), 'disabled', true );

			$options .= sprintf(
				'<label class="field-kit__media-size"><input%1$s /><span>%2$s</span></label>',
				$input->render(),
				esc_html( $size['label'] )
			);
		}

		$legend = (string) $field->get( 'size_label', '' );

		if ( '' === $legend ) {
			$legend = sprintf(
				/* translators: %s: field label */
				__( 'Size of %s', 'sugarcommerce' ),
				$field->label()
			);
		}

		return sprintf(
			'<fieldset class="field-kit__media-sizes"><legend class="screen-reader-text">%1$s</legend>%2$s</fieldset>',
			esc_html( $legend ),
			$options
		);
	}

	/**
	 * The sizes offered, each with its words and its height.
	 *
	 * `name => height` or `name => [ 'label' => ..., 'height' => ... ]`; a
	 * size with no height of at least a pixel is left out.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, array{label: string, height: int}> By name; empty
	 *                                                         when none.
	 * @since 1.0.0
	 */
	public function sizes( Field $field ): array {
		$sizes = [];

		foreach ( (array) $field->get( 'sizes', [] ) as $name => $size ) {
			$name   = sanitize_key( (string) $name );
			$size   = is_array( $size ) ? $size : [ 'height' => $size ];
			$height = (int) ( $size['height'] ?? 0 );

			if ( '' === $name || $height < 1 ) {
				continue;
			}

			$label = (string) ( $size['label'] ?? '' );

			$sizes[ $name ] = [
				'label'  => '' !== $label ? $label : Text::humanize( (string) $name ),
				'height' => $height,
			];
		}

		return $sizes;
	}

	/**
	 * The key the size is kept under.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function size_key( Field $field ): string {
		$key = (string) $field->get( 'size_key', '' );

		return '' !== $key ? $key : $field->key() . '_size';
	}

	/**
	 * The size the field holds: the one stored, while it is one offered,
	 * and otherwise `size_default`, or the first.
	 *
	 * @param Field $field The field.
	 *
	 * @return string Empty when the field has no sizes.
	 * @since 1.0.0
	 */
	public function current_size( Field $field ): string {
		$sizes = $this->sizes( $field );

		if ( [] === $sizes ) {
			return '';
		}

		$stored = ( (array) $field->get( 'companions', [] ) )[ $this->size_key( $field ) ] ?? '';
		$stored = is_scalar( $stored ) ? (string) $stored : '';

		if ( isset( $sizes[ $stored ] ) ) {
			return $stored;
		}

		$default = (string) $field->get( 'size_default', '' );

		return isset( $sizes[ $default ] ) ? $default : (string) array_key_first( $sizes );
	}

	/**
	 * What the size's radios are called in the submission: a sibling of
	 * the image, wherever the image is.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function size_name( Field $field ): string {
		$key  = $this->size_key( $field );
		$name = $field->input_name();

		if ( str_ends_with( $name, '[' . $field->key() . ']' ) ) {
			return substr( $name, 0, -strlen( $field->key() ) - 2 ) . '[' . $key . ']';
		}

		return $key;
	}

	/**
	 * The size is kept beside the image, when there are sizes.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function companion_keys( Field $field ): array {
		return [] === $this->sizes( $field ) ? [] : [ $this->size_key( $field ) ];
	}

	/**
	 * A size that was posted, when it is one offered; otherwise nothing,
	 * which a field set stores as no size -- the default, when read.
	 *
	 * @param Field  $field The field.
	 * @param string $key   Which companion.
	 * @param mixed  $raw   What was submitted.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function companion_value( Field $field, string $key, mixed $raw ): string {
		$raw = is_scalar( $raw ) ? sanitize_key( (string) $raw ) : '';

		return isset( $this->sizes( $field )[ $raw ] ) ? $raw : '';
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
			[ 'preview_size', 'choose_label', 'replace_label', 'sizes', 'size_key', 'size_default', 'size_label' ]
		);
	}
}
