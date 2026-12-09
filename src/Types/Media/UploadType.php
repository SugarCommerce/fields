<?php
/**
 * Upload Field Type
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Media;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Rules;
use SugarCommerce\Fields\Types\AbstractType;
use SugarCommerce\Fields\Utils\Runtime;

/**
 * A file sent with a public form: the browser's own file box, for somebody
 * with no media library to choose from -- a certificate, a receipt, a
 * photo of a fault.
 *
 * Nothing is stored. The value is the file PHP received -- `name` (as it
 * was called), `tmp_name`, `size`, and `type` and `ext` as its bytes say,
 * not as its name or the browser does -- handed to the form's `on_submit`,
 * which moves it somewhere of its own (a protected folder, a bucket) before
 * the request ends and PHP deletes it.
 *
 * `accept` lists the extensions allowed (`[ 'pdf', 'jpg', 'png' ]`); a file
 * whose contents are not one of them is refused, whatever it is called.
 * `max_size` is the most it may weigh, in bytes: the server's own limit when
 * not given. Only on a form `Form` posts itself -- a form with one is never
 * sent over REST.
 *
 * @since 1.0.0
 */
final class UploadType extends AbstractType {

	/**
	 * Draw the file box.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$attributes->set( 'type', 'file' );
		$attributes->add_class( 'field-kit__input', 'field-kit__input--upload' );

		$accept = self::accept( $field );

		$attributes->set_if( [] !== $accept, 'accept', implode( ',', array_map( static fn( string $ext ): string => '.' . $ext, $accept ) ) );

		return sprintf( '<input%s />', $attributes->render() );
	}

	/**
	 * The file PHP received, with its real type, or '' for none.
	 *
	 * @param mixed $value The file's entry, as `$_FILES` holds it.
	 * @param Field $field The field.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): mixed {
		if ( ! is_array( $value ) || ! isset( $value['error'] ) || ! is_scalar( $value['error'] ) ) {
			return '';
		}

		$error = (int) $value['error'];

		if ( UPLOAD_ERR_NO_FILE === $error ) {
			return '';
		}

		$name = is_scalar( $value['name'] ?? null ) ? sanitize_file_name( (string) $value['name'] ) : '';
		$tmp  = is_scalar( $value['tmp_name'] ?? null ) ? (string) $value['tmp_name'] : '';
		$file = [
			'name'     => $name,
			'tmp_name' => $tmp,
			'size'     => (int) ( is_scalar( $value['size'] ?? null ) ? $value['size'] : 0 ),
			'error'    => $error,
			'type'     => '',
			'ext'      => '',
		];

		if ( UPLOAD_ERR_OK === $error && '' !== $tmp && '' !== $name && is_file( $tmp ) ) {
			$file['size'] = (int) filesize( $tmp );

			[ $file['ext'], $file['type'] ] = self::real_type( $tmp, $name, self::accept( $field ) );
		}

		return $file;
	}

	/**
	 * Whether the file can be taken: arrived whole, sent by this request,
	 * no heavier than allowed, and one of the types allowed.
	 *
	 * @param mixed $value The sanitized value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function validate( mixed $value, Field $field ): string {
		if ( ! is_array( $value ) ) {
			return '';
		}

		$name = Rules::name( $field );
		$max  = self::max_size( $field );

		if ( in_array( $value['error'], [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) || ( $max > 0 && $value['size'] > $max ) ) {
			return sprintf(
				/* translators: 1: field label, 2: the largest size allowed, such as "5 MB" */
				__( '%1$s must be %2$s or smaller.', 'sugarcommerce' ),
				$name,
				function_exists( 'size_format' ) ? (string) size_format( $max ) : $max . ' B'
			);
		}

		if ( UPLOAD_ERR_OK !== $value['error'] || ! self::arrived( $value, $field ) ) {
			return sprintf(
				/* translators: %s: field label */
				__( '%s could not be uploaded. Please try again.', 'sugarcommerce' ),
				$name
			);
		}

		if ( '' === $value['ext'] ) {
			$accept = self::accept( $field );

			return [] === $accept
				? sprintf(
					/* translators: %s: field label */
					__( '%s is not a type of file this site accepts.', 'sugarcommerce' ),
					$name
				)
				: sprintf(
					/* translators: 1: field label, 2: the types allowed, such as "PDF, JPG, PNG" */
					__( '%1$s must be one of these types: %2$s.', 'sugarcommerce' ),
					$name,
					strtoupper( implode( ', ', $accept ) )
				);
		}

		return parent::validate( $value, $field );
	}

	/**
	 * Whether the file is one PHP received with this request.
	 *
	 * The `upload_trusted` filter answers for a file a caller handed over
	 * itself -- a test, an import -- rather than one the request carried.
	 *
	 * @param array<string, mixed> $value The file.
	 * @param Field                $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function arrived( array $value, Field $field ): bool {
		$tmp = (string) $value['tmp_name'];

		if ( '' === $tmp || ! is_file( $tmp ) ) {
			return false;
		}

		return is_uploaded_file( $tmp ) || (bool) apply_filters( Runtime::hook( 'upload_trusted' ), false, $value, $field );
	}

	/**
	 * The extension and type the file's bytes say it is, among those
	 * allowed: `[ '', '' ]` when it is none of them.
	 *
	 * @param string   $path   Where it is.
	 * @param string   $name   What it is called.
	 * @param string[] $accept The extensions allowed; none means the site's own list.
	 *
	 * @return array{0: string, 1: string}
	 * @since 1.0.0
	 */
	private static function real_type( string $path, string $name, array $accept ): array {
		if ( ! function_exists( 'wp_check_filetype_and_ext' ) ) {
			return [ '', '' ];
		}

		$mimes = null;

		if ( [] !== $accept && function_exists( 'wp_get_mime_types' ) ) {
			$mimes = [];

			foreach ( wp_get_mime_types() as $extensions => $mime ) {
				if ( [] !== array_intersect( explode( '|', (string) $extensions ), $accept ) ) {
					$mimes[ (string) $extensions ] = (string) $mime;
				}
			}
		}

		$checked = wp_check_filetype_and_ext( $path, $name, $mimes );
		$ext     = strtolower( (string) ( $checked['ext'] ?? '' ) );
		$type    = (string) ( $checked['type'] ?? '' );

		if ( '' === $ext || '' === $type || ( [] !== $accept && ! in_array( $ext, $accept, true ) ) ) {
			return [ '', '' ];
		}

		return [ $ext, $type ];
	}

	/**
	 * The extensions allowed, lower case, without dots.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public static function accept( Field $field ): array {
		$accept = array_map(
			static fn( $ext ): string => strtolower( ltrim( trim( (string) $ext ), '.' ) ),
			(array) $field->get( 'accept', [] )
		);

		return array_values( array_unique( array_filter( $accept ) ) );
	}

	/**
	 * The most a file may weigh, in bytes: `max_size`, or the server's limit.
	 *
	 * @param Field $field The field.
	 *
	 * @return int
	 * @since 1.0.0
	 */
	public static function max_size( Field $field ): int {
		$max = (int) $field->get( 'max_size', 0 );

		if ( $max > 0 ) {
			return $max;
		}

		return function_exists( 'wp_max_upload_size' ) ? (int) wp_max_upload_size() : 0;
	}

	/**
	 * The configuration keys this type reads.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		return [ 'accept', 'max_size' ];
	}
}
