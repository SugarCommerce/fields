<?php
/**
 * Attachments Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Nested;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Contracts\AdminOnly;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Icons;
use SugarCommerce\Fields\Types\AbstractMediaType;
use SugarCommerce\Fields\Types\Media\FileUrlType;

/**
 * A list of files, drawn as attachments.
 *
 * Each row is one path -- a link, a storage address, a path on the server --
 * and is drawn as a tile rather than a text box: what the file is, what it
 * is called and how large, in a grid two across, the way files sit above a
 * message that is about to be sent. A path is not what anybody wants to look
 * at: most of one is a bucket and a folder, and the part that matters is the
 * last twenty characters of a box that shows the first forty.
 *
 * Still a repeater underneath, one path to a row, so what is submitted, how
 * rows are reordered and how one is removed are the repeater's. What this
 * adds: an icon tinted by the kind of file, the name cut short in its middle
 * (`-stems.zip` and `-loops.zip` after the same forty characters stay told
 * apart), the remove button on a tile's corner shown when it is pointed at
 * or tabbed into, and under the list "Add file" (the media library), a
 * button for each file source (`file_sources`, as `file_url` has) and
 * "Insert from URL", which opens an input in place. Pressing a tile changes
 * its file: one that was picked is asked about (Replace… or Edit link), one
 * that was typed is typed again.
 *
 * Config, beyond a repeater's:
 *
 * - `kinds` -- extensions by kind, which the icon and its tint follow.
 * - `icons` -- an icon (`set:name`) by kind, `file` for the rest.
 * - `locations` -- where a path says its file is kept, in order:
 *   `[ id => [ 'label' => …, 'prefixes' => [ … ], 'plain' => bool,
 *   'pictures' => bool ] ]`. The first whose prefix the path starts with;
 *   a path with no scheme is the one marked `plain`, and any other link is
 *   `link`. The label is what a tile says under its name until it knows a
 *   size; `pictures` shows an image kept there as itself. A tile carries
 *   its location as `data-source`, for a stylesheet.
 * - `media` -- the location the media library's files are in, so a tile
 *   from there offers Replace… through it.
 * - `paths` -- whether a path with no scheme may be typed.
 * - `protocols` -- schemes besides the web's a typed value may use (`s3`,
 *   as `scheme://bucket/key`); a source's own are added.
 * - `describe` -- `( string $path, Field $field ): array` with any of
 *   `name`, `kind`, `source`, `meta` and `picture` (a URL), for a file the
 *   plugin knows more about than its path says.
 * - `below` -- `( string $path, Field $field, array $about ): string`,
 *   markup a plugin puts inside a tile, under its body: a note, a box of
 *   its own. `$about` is what `describe` said, any key of the plugin's own
 *   included, so a file looked up once is not looked up again. Also called
 *   with '' for the template a new row is cloned from.
 * - `sanitize_path` -- `( mixed $value ): string`, a path as it may be
 *   stored; '' drops the row.
 * - `strings` -- the words the script says, over the defaults.
 * - `upload_params`, `sources`, `accept` -- as on `file_url`.
 *
 * @since 1.0.0
 */
final class AttachmentsType extends RepeaterType implements AdminOnly {

	/**
	 * The one field of a row.
	 */
	private const string KEY = 'path';

	/**
	 * The type's id.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function id(): string {
		return 'attachments';
	}

	/**
	 * Wording about files, and the kinds a tile tells apart.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function defaults(): array {
		return array_merge(
			parent::defaults(),
			[
				'add_label'   => __( 'Add file', 'sugarcommerce' ),
				'empty_label' => __( 'No files yet.', 'sugarcommerce' ),
				'kinds'       => self::default_kinds(),
				'icons'       => self::default_icons(),
				'locations'   => [
					'link' => [ 'label' => __( 'Link', 'sugarcommerce' ) ],
				],
				'paths'       => false,
				'protocols'   => [],
				'fields'      => [
					self::KEY => [
						'type'  => 'hidden',
						'label' => __( 'File', 'sugarcommerce' ),
					],
				],
			]
		);
	}

	/**
	 * The kinds of file a tile tells apart, and the extensions of each.
	 *
	 * @return array<string, string[]>
	 * @since 1.0.0
	 */
	public static function default_kinds(): array {
		return [
			'archive'  => [ 'zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'bz2', 'xz' ],
			'audio'    => [ 'wav', 'mp3', 'flac', 'aif', 'aiff', 'ogg', 'oga', 'm4a', 'aac', 'wma', 'mid', 'midi' ],
			'video'    => [ 'mp4', 'mov', 'm4v', 'avi', 'mkv', 'webm', 'wmv', 'mpg', 'mpeg' ],
			'image'    => [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp', 'tif', 'tiff', 'heic', 'ico' ],
			'pdf'      => [ 'pdf' ],
			'document' => [ 'doc', 'docx', 'odt', 'rtf', 'pages', 'xls', 'xlsx', 'ods', 'numbers', 'ppt', 'pptx', 'odp', 'key', 'epub' ],
			'code'     => [ 'js', 'mjs', 'ts', 'css', 'scss', 'html', 'htm', 'php', 'py', 'rb', 'json', 'xml', 'yml', 'yaml', 'sh', 'sql', 'c', 'cpp', 'h', 'java', 'go', 'rs', 'swift' ],
			'text'     => [ 'txt', 'md', 'csv', 'log', 'nfo' ],
		];
	}

	/**
	 * The icon each kind is drawn with.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	public static function default_icons(): array {
		return [
			'file'     => 'heroicons-outline:document',
			'archive'  => 'heroicons-outline:archive-box',
			'audio'    => 'heroicons-outline:musical-note',
			'video'    => 'heroicons-outline:film',
			'image'    => 'heroicons-outline:photo',
			'pdf'      => 'heroicons-outline:document-text',
			'document' => 'heroicons-outline:document-text',
			'code'     => 'heroicons-outline:code-bracket',
			'text'     => 'heroicons-outline:document-text',
		];
	}

	/**
	 * Render the tiles, the template and the buttons under them.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		return parent::render( $this->prepared( $field ), $attributes );
	}

	/**
	 * The field with its row's one field drawn as a tile.
	 *
	 * @param Field $field The field.
	 *
	 * @return Field
	 * @since 1.0.0
	 */
	private function prepared( Field $field ): Field {
		return $field->with_config(
			[
				'fields' => [
					self::KEY => [
						'type'            => 'custom',
						'label'           => __( 'File', 'sugarcommerce' ),
						'render_callback' => fn( Field $child, Attributes $attributes ): string => $this->tile_for( $field, $child ),
					],
				],
			]
		);
	}

	/**
	 * A tile is not a line of a one-field list, and is not drawn as one.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	protected function is_single_line( Field $field ): bool {
		return false;
	}

	/**
	 * The list's own class, beside the repeater's.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	protected function modifiers( Field $field ): array {
		return [ 'field-kit__attachments' ];
	}

	/**
	 * One row's tile, with the hidden input that carries its path.
	 *
	 * @param Field $field The list.
	 * @param Field $child The row's path field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function tile_for( Field $field, Field $child ): string {
		$path = is_scalar( $child->value() ) ? trim( (string) $child->value() ) : '';

		return self::tile(
			$field,
			$path,
			sprintf(
				'<input type="hidden" class="field-kit__attachment-path" id="%s" name="%s" value="%s" />',
				esc_attr( $child->input_id() ),
				esc_attr( $child->input_name() ),
				esc_attr( $path )
			)
		);
	}

	/**
	 * One file as a tile.
	 *
	 * @param Field  $field The list.
	 * @param string $path  The file's path; '' for the blank a new row is.
	 * @param string $input The hidden input carrying it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function tile( Field $field, string $path, string $input ): string {
		$about  = self::describe( $field, $path );
		$parts  = self::split_name( $about['name'] );
		$below  = $field->get( 'below' );
		$extras = is_callable( $below ) ? (string) $below( $path, $field, $about ) : '';

		return sprintf(
			'<div class="field-kit__attachment" data-kind="%1$s" data-source="%2$s" data-name="%3$s">%4$s' .
			'<button type="button" class="field-kit__attachment-body" title="%3$s">' .
			'<span class="field-kit__attachment-icon">%5$s</span>' .
			'<span class="field-kit__attachment-text">' .
			'<span class="field-kit__attachment-name"><span class="field-kit__attachment-name-start">%6$s</span><span class="field-kit__attachment-name-end">%7$s</span></span>' .
			'<span class="field-kit__attachment-meta">%8$s</span>' .
			'</span></button>%9$s</div>',
			esc_attr( $about['kind'] ),
			esc_attr( $about['source'] ),
			esc_attr( $about['name'] ),
			$input,
			'' !== $about['picture']
				? sprintf( '<img src="%s" alt="" loading="lazy" />', esc_url( $about['picture'] ) )
				: self::icon( $field, $about['kind'] ),
			esc_html( $parts[0] ),
			esc_html( $parts[1] ),
			esc_html( $about['meta'] ),
			$extras
		);
	}

	/**
	 * What a tile says about a file: the plugin's account of it where it
	 * gives one, and what the path says otherwise.
	 *
	 * @param Field  $field The list.
	 * @param string $path  The path.
	 *
	 * @return array{name: string, kind: string, source: string, meta: string, picture: string} And
	 *         any other key the plugin's answer had, for its `below`.
	 * @since 1.0.0
	 */
	public static function describe( Field $field, string $path ): array {
		if ( '' === $path ) {
			return [
				'name'    => '',
				'kind'    => 'file',
				'source'  => '',
				'meta'    => '',
				'picture' => '',
			];
		}

		$callback = $field->get( 'describe' );
		$given    = is_callable( $callback ) ? (array) $callback( $path, $field ) : [];
		$name     = (string) ( $given['name'] ?? self::name_of( $path ) );
		$source   = (string) ( $given['source'] ?? self::location_of( $field, $path ) );
		$labels   = self::location_labels( $field );

		return [
			'name'    => $name,
			'kind'    => (string) ( $given['kind'] ?? self::kind_of( $field, $name ) ),
			'source'  => $source,

			// What is worth knowing is the size. Where nobody could find it
			// out, where the file is kept is the next best thing to say.
			'meta'    => (string) ( $given['meta'] ?? '' ) ?: ( $labels[ $source ] ?? '' ),
			'picture' => (string) ( $given['picture'] ?? '' ),
		] + $given;
	}

	/**
	 * What a file is called: the last part of where it is.
	 *
	 * @param string $path The path.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function name_of( string $path ): string {
		$path = (string) preg_replace( '/[?#].*$/', '', $path );
		$last = basename( str_replace( '\\', '/', $path ) );

		return '' !== $last ? rawurldecode( $last ) : __( 'download', 'sugarcommerce' );
	}

	/**
	 * What kind of file a name suggests.
	 *
	 * @param Field  $field The list.
	 * @param string $name  The name.
	 *
	 * @return string A kind, or `file`.
	 * @since 1.0.0
	 */
	public static function kind_of( Field $field, string $name ): string {
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );

		foreach ( (array) $field->get( 'kinds', [] ) as $kind => $extensions ) {
			if ( '' !== $extension && in_array( $extension, (array) $extensions, true ) ) {
				return (string) $kind;
			}
		}

		return 'file';
	}

	/**
	 * Where a path says its file is kept.
	 *
	 * @param Field  $field The list.
	 * @param string $path  The path.
	 *
	 * @return string A key of `locations`, or `link`.
	 * @since 1.0.0
	 */
	public static function location_of( Field $field, string $path ): string {
		$plain = ! preg_match( '/^[a-z][a-z0-9+.-]*:/i', $path );

		foreach ( self::locations( $field ) as $id => $location ) {
			foreach ( $location['prefixes'] as $prefix ) {
				if ( str_starts_with( self::bare( $path ), self::bare( $prefix ) ) ) {
					return $id;
				}
			}

			if ( $plain && $location['plain'] ) {
				return $id;
			}
		}

		return 'link';
	}

	/**
	 * A link without its scheme, so `http://` and `https://` to the same
	 * place are one place.
	 *
	 * @param string $url A link or a prefix of one.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function bare( string $url ): string {
		return (string) preg_replace( '#^https?://#i', '', $url );
	}

	/**
	 * The locations, each with every key.
	 *
	 * @param Field $field The list.
	 *
	 * @return array<string, array{label: string, prefixes: string[], plain: bool, pictures: bool}>
	 * @since 1.0.0
	 */
	private static function locations( Field $field ): array {
		$locations = [];

		foreach ( (array) $field->get( 'locations', [] ) as $id => $location ) {
			if ( ! is_string( $id ) || ! is_array( $location ) ) {
				continue;
			}

			$locations[ $id ] = [
				'label'    => (string) ( $location['label'] ?? '' ),
				'prefixes' => array_values( array_filter( array_map( 'strval', (array) ( $location['prefixes'] ?? [] ) ), 'strlen' ) ),
				'plain'    => ! empty( $location['plain'] ),
				'pictures' => ! empty( $location['pictures'] ),
			];
		}

		return $locations;
	}

	/**
	 * Each location's label.
	 *
	 * @param Field $field The list.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function location_labels( Field $field ): array {
		return array_map( static fn( array $location ): string => $location['label'], self::locations( $field ) );
	}

	/**
	 * A kind's icon.
	 *
	 * @param Field  $field The list.
	 * @param string $kind  The kind.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function icon( Field $field, string $kind ): string {
		$icons = (array) $field->get( 'icons', [] );

		return Icons::render( $icons[ $kind ] ?? $icons['file'] ?? 'heroicons-outline:document' );
	}

	/**
	 * A name in two parts, so it can be cut short in the middle.
	 *
	 * The end of a file's name is the part that tells two of them apart, and
	 * cutting a long name at the end is cutting exactly that. The first part
	 * gives way and the second is always drawn whole: an extension of an
	 * ordinary length, or the last six characters of a long name with none.
	 *
	 * @param string $name A file's name.
	 *
	 * @return array{0: string, 1: string} The part that may be cut, and the
	 *                                     part that is kept.
	 * @since 1.0.0
	 */
	public static function split_name( string $name ): array {
		$length = mb_strlen( $name );
		$dot    = mb_strrpos( $name, '.' );
		$keep   = false !== $dot && $dot > 0 && $length - $dot <= 9 ? $length - $dot : 0;

		if ( 0 === $keep && $length > 12 ) {
			$keep = 6;
		}

		return [ mb_substr( $name, 0, $length - $keep ), 0 === $keep ? '' : mb_substr( $name, -$keep ) ];
	}

	/**
	 * The buttons under the list, where a repeater has its add button.
	 *
	 * "Add file" is a `file_url` picker of its own whose value is never
	 * submitted: whatever the media library or a source puts in it becomes
	 * a tile. What the script needs to draw a tile the way this class does
	 * rides on the bar.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function render_add_button( Field $field ): string {
		$picker = new Attributes();
		$picker->add_class( 'field-kit__media', 'field-kit__media--file_url', 'field-kit__attachments-picker' );
		$picker->set( 'data-frame-title', $this->strings( $field )['frameTitle'] );
		$picker->set( 'data-choose-label', $this->strings( $field )['frameButton'] );
		$picker->set( 'data-returns', 'url' );
		$picker->set_if( $field->has( 'upload_params' ) && '' !== AbstractMediaType::upload_params( $field ), 'data-upload-params', AbstractMediaType::upload_params( $field ) );
		$picker->set_if( $field->has( 'accept' ), 'data-accept', implode( ',', array_map( 'strval', (array) $field->get( 'accept', [] ) ) ) );

		// Never submitted: no name.
		$value = new Attributes();
		$value->set( 'type', 'hidden' );
		$value->add_class( 'field-kit__media-value' );

		$bar = new Attributes();
		$bar->add_class( 'field-kit__attachments-bar' );
		$bar->set( 'data-attachments', (string) wp_json_encode( $this->script_config( $field ) ) );

		return sprintf(
			'<div%1$s><div class="field-kit__attachments-buttons">' .
			'<span%2$s><input%6$s />' .
			'<button type="button" class="button field-kit__media-choose">%3$s</button>%4$s</span>' .
			'<button type="button" class="button field-kit__attachments-insert" aria-expanded="false">%5$s</button>' .
			'</div></div>',
			$bar->render(),
			$picker->render(),
			esc_html( (string) $field->get( 'add_label', $this->strings( $field )['add'] ) ),
			false === $field->get( 'sources', true ) ? '' : FileUrlType::source_buttons( $field ),
			esc_html( $this->strings( $field )['insert'] ),
			$value->render()
		);
	}

	/**
	 * What the script needs to name a file, pick its icon and say where it
	 * is kept by the same rules as this class, for a file that has not been
	 * past the server.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private function script_config( Field $field ): array {
		$icons = [];

		foreach ( array_keys( (array) $field->get( 'icons', [] ) ) as $kind ) {
			// Drawn here, from the icon sets, and never from anything typed.
			$icons[ $kind ] = self::icon( $field, (string) $kind );
		}

		$sources = [];

		foreach ( self::sources( $field ) as $id => $source ) {
			$sources[ $id ] = array_values( array_map( 'strtolower', array_map( 'strval', (array) ( $source['protocols'] ?? [] ) ) ) );
		}

		return [
			'kinds'     => (array) $field->get( 'kinds', [] ),
			'icons'     => $icons,
			'locations' => self::locations( $field ),
			'media'     => (string) $field->get( 'media', '' ),
			'paths'     => (bool) $field->get( 'paths', false ),
			'protocols' => $this->protocols( $field ),
			'sources'   => $sources,
			'strings'   => $this->strings( $field ),
		];
	}

	/**
	 * The schemes besides the web's a typed value may use: the field's and
	 * its sources'.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private function protocols( Field $field ): array {
		$protocols = array_map( 'strval', (array) $field->get( 'protocols', [] ) );

		foreach ( self::sources( $field ) as $source ) {
			$protocols = array_merge( $protocols, array_map( 'strval', (array) ( $source['protocols'] ?? [] ) ) );
		}

		$protocols = array_diff( array_map( 'strtolower', $protocols ), [ 'http', 'https', 'javascript', 'vbscript', 'data' ] );

		return array_values( array_unique( $protocols ) );
	}

	/**
	 * The file sources offered under the list: `sources` as on `file_url`.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, array<string, mixed>>
	 * @since 1.0.0
	 */
	private static function sources( Field $field ): array {
		return false === $field->get( 'sources', true ) ? [] : FileUrlType::sources( $field );
	}

	/**
	 * The words the script says.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private function strings( Field $field ): array {
		$defaults = [
			'add'         => __( 'Add file', 'sugarcommerce' ),
			'insert'      => __( 'Insert from URL', 'sugarcommerce' ),
			'frameTitle'  => __( 'Choose a file', 'sugarcommerce' ),
			'frameButton' => __( 'Add file', 'sugarcommerce' ),
			'inputLabel'  => __( 'Link to the file', 'sugarcommerce' ),
			'placeholder' => __( 'https://…', 'sugarcommerce' ),
			'addPath'     => __( 'Add', 'sugarcommerce' ),
			'savePath'    => __( 'Save', 'sugarcommerce' ),
			'cancel'      => __( 'Cancel', 'sugarcommerce' ),
			'invalid'     => __( 'Enter a link to the file.', 'sugarcommerce' ),
			'download'    => __( 'download', 'sugarcommerce' ),
			/* translators: %s: a file's name */
			'remove'      => __( 'Remove %s', 'sugarcommerce' ),
			/* translators: %s: a file's name. {position} and {total} are replaced by the script and must be kept. */
			'reorder'     => __( 'Reorder %s, {position} of {total}', 'sugarcommerce' ),
			/* translators: %s: a file's name */
			'change'      => __( 'Change %s', 'sugarcommerce' ),
			'replace'     => __( 'Replace…', 'sugarcommerce' ),
			'editPath'    => __( 'Edit link', 'sugarcommerce' ),
		];

		$given = array_filter( (array) $field->get( 'strings', [] ), 'is_string' );

		return array_merge( $defaults, array_intersect_key( $given, $defaults ) );
	}

	/**
	 * Coerce a submitted value: a row a path, in the order sent, each path
	 * as it may be stored and none of them twice.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return array<int, array<string, string>>
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): array {
		if ( ! is_array( $value ) ) {
			return [];
		}

		$rows = [];
		$seen = [];

		foreach ( $value as $row ) {
			$path = $this->sanitize_path( is_array( $row ) ? ( $row[ self::KEY ] ?? '' ) : $row, $field );

			if ( '' === $path || isset( $seen[ $path ] ) ) {
				continue;
			}

			$seen[ $path ] = true;
			$rows[]        = [ self::KEY => $path ];
		}

		return $this->apply_max_rows( $rows, $field );
	}

	/**
	 * One path as it may be stored.
	 *
	 * The field's own `sanitize_path` where it has one. Otherwise a link on
	 * the web or in one of the field's schemes, and -- with `paths` -- a
	 * path with no scheme at all.
	 *
	 * @param mixed $value What was sent.
	 * @param Field $field The field.
	 *
	 * @return string The path, or '' for something that is not one.
	 * @since 1.0.0
	 */
	private function sanitize_path( mixed $value, Field $field ): string {
		$callback = $field->get( 'sanitize_path' );

		if ( is_callable( $callback ) ) {
			return trim( (string) $callback( $value ) );
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = trim( (string) $value );

		if ( ! preg_match( '/^[a-z][a-z0-9+.-]*:/i', $value ) ) {
			return $field->get( 'paths', false ) ? sanitize_text_field( $value ) : '';
		}

		return esc_url_raw( $value, array_merge( [ 'http', 'https' ], $this->protocols( $field ) ) );
	}

	/**
	 * Media and the file sources' scripts, as a file field has.
	 *
	 * @return array{scripts: string[], styles: string[]}
	 * @since 1.0.0
	 */
	#[\Override]
	public function dependencies(): array {
		return [
			'scripts' => [ 'media-upload', 'media-views' ],
			'styles'  => [],
		];
	}

	/**
	 * A list of paths.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		return [
			'type'  => 'array',
			'items' => [
				'type'       => 'object',
				'properties' => [
					self::KEY => [ 'type' => 'string' ],
				],
			],
		];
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
			[ 'accept', 'below', 'describe', 'icons', 'kinds', 'locations', 'media', 'paths', 'protocols', 'sanitize_path', 'sources', 'strings', 'upload_params' ]
		);
	}
}
