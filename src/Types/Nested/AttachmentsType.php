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
use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\Icons\Icons;
use SugarCommerce\Fields\Types\AbstractMediaType;
use SugarCommerce\Fields\Types\Media\FileUrlType;

/**
 * A list of files, drawn as attachments.
 *
 * Each row is one path -- a storage address, a path on the server, the
 * media library's -- and is drawn as what it is rather than as a text box:
 * an icon tinted by the kind of file, what it is called, and under that its
 * size and where it is kept. A path is not what anybody wants to look at:
 * most of one is a bucket and a folder, and the part that matters is the
 * last twenty characters of a box that shows the first forty.
 *
 * Still a repeater underneath, one path to a row, so what is submitted, how
 * rows are reordered and how one is removed are the repeater's. What this
 * adds: the row as drawn, with the file's name cut short in its middle
 * (`-stems.zip` and `-loops.zip` after the same forty characters stay told
 * apart); with `rename`, a name of its own for the people the file is for,
 * written in place and kept as the row's `label`; and under the list one
 * place to add to it -- "Add files" (the media library), files dropped on
 * it, uploaded one after another, and a button for each file source
 * (`file_sources`, as `file_url` has).
 *
 * Config, beyond a repeater's:
 *
 * - `kinds` -- extensions by kind, which the icon and its tint follow.
 * - `icons` -- an icon (`set:name`) by kind, `file` for the rest.
 * - `locations` -- where a path says its file is kept, in order:
 *   `[ id => [ 'label' => …, 'prefixes' => [ … ], 'plain' => bool,
 *   'pictures' => bool ] ]`. The first whose prefix the path starts with;
 *   a path with no scheme is the one marked `plain`, and any other is
 *   `link`. The label is said after the size; `pictures` shows an image
 *   kept there as itself. A row carries its location as `data-source`, for
 *   a stylesheet.
 * - `paths` -- whether a path with no scheme is kept.
 * - `protocols` -- schemes besides the web's that are kept (`s3`, as
 *   `scheme://bucket/key`); a source's own are added.
 * - `rename` -- whether a file may be given a name of its own, as `label`
 *   beside its path.
 * - `describe` -- `( string $path, Field $field ): array` with any of
 *   `name`, `kind`, `source`, `meta` and `picture` (a URL), for a file the
 *   plugin knows more about than its path says.
 * - `below` -- `( string $path, Field $field, array $about ): string`,
 *   markup a plugin puts inside a row, under the file: a note, a box of
 *   its own. `$about` is what `describe` said, any key of the plugin's own
 *   included, so a file looked up once is not looked up again. Also called
 *   with '' for the template a new row is cloned from.
 * - `checkboxes` -- boxes under each file, a yes or no each, kept in the row
 *   beside its path: `[ key => [ 'label' => …, 'tooltip' => …, 'kinds' =>
 *   [ … ] ] ]`. One is offered only under a file of a kind it names (all
 *   kinds where it names none): hidden, and sending nothing, under any
 *   other, and shown as soon as a file of its kind is put in a row. A box
 *   drawn sends its answer either way (`1` or `0`); a row sent without the
 *   key leaves it as it was. `path` and `label` are not keys a box may
 *   have. (Not `options`, which is a list of choices in every other field.)
 * - `shared` -- whether a file is one thing on every list of the form: the
 *   same path in two lists (a file on two prices) says the same name and
 *   ticks the same boxes, as either is changed, and a file just put in a
 *   row takes what another list already says of it.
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
	 * What a renamed file's own name is kept under.
	 */
	private const string LABEL = 'label';

	/**
	 * The longest name a file may be given.
	 */
	private const int LABEL_MAX = 200;

	/**
	 * What a row keeps of its own, which no box may be called.
	 */
	private const array RESERVED = [ self::KEY, self::LABEL ];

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
	 * Wording about files, and the kinds an icon tells apart.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function defaults(): array {
		return array_merge(
			parent::defaults(),
			[
				'add_label'   => __( 'Add files', 'sugarcommerce' ),
				'empty_label' => __( 'No files yet.', 'sugarcommerce' ),
				'kinds'       => self::default_kinds(),
				'icons'       => self::default_icons(),
				'locations'   => [
					'link' => [ 'label' => __( 'Link', 'sugarcommerce' ) ],
				],
				'paths'       => false,
				'protocols'   => [],
				'rename'      => false,
				'checkboxes'  => [],
				'shared'      => false,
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
	 * The kinds of file a row tells apart, and the extensions of each.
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
	 * Render the files, the template and the place more are added.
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
	 * The field with its row's one field drawn as the file it is.
	 *
	 * @param Field $field The field.
	 *
	 * @return Field
	 * @since 1.0.0
	 */
	private function prepared( Field $field ): Field {
		// A path is in the list once, so it says which row's name and
		// answers are whose.
		$rows = array_column( $this->rows( $field ), null, self::KEY );

		return $field->with_config(
			[
				'fields' => [
					self::KEY => [
						'type'            => 'custom',
						'label'           => __( 'File', 'sugarcommerce' ),
						'render_callback' => fn( Field $child, Attributes $attributes ): string => $this->file_for( $field, $child, $rows ),
					],
				],
			]
		);
	}

	/**
	 * A file is not a line of a one-field list, and is not drawn as one.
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
	 * One row's file, with the hidden input that carries its path.
	 *
	 * @param Field                              $field The list.
	 * @param Field                              $child The row's path field.
	 * @param array<string, array<string, mixed>> $rows  The rows stored, by path.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function file_for( Field $field, Field $child, array $rows ): string {
		$path = is_scalar( $child->value() ) ? trim( (string) $child->value() ) : '';
		$row  = '' === $path ? [] : (array) ( $rows[ $path ] ?? [] );

		return $this->file(
			$field,
			$path,
			$row,
			$child->input_name(),
			sprintf(
				'<input type="hidden" class="field-kit__attachment-path" id="%s" name="%s" value="%s" />',
				esc_attr( $child->input_id() ),
				esc_attr( $child->input_name() ),
				esc_attr( $path )
			)
		);
	}

	/**
	 * One file as it is drawn.
	 *
	 * @param Field                $field The list.
	 * @param string               $path  The file's path; '' for the blank a new row is.
	 * @param array<string, mixed> $row   What the row keeps: its name and its answers.
	 * @param string               $base  What the path is submitted as, which the rest are named after.
	 * @param string               $input The hidden input carrying the path.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function file( Field $field, string $path, array $row, string $base, string $input ): string {
		$about   = self::describe( $field, $path );
		$label   = $field->get( 'rename', false ) ? trim( (string) ( $row[ self::LABEL ] ?? '' ) ) : '';
		$name    = self::named( $base, self::LABEL );
		$title   = '' === $label ? self::split_name( $about['name'] ) : [ $label, '' ];
		$below   = $field->get( 'below' );
		$extras  = is_callable( $below ) ? (string) $below( $path, $field, $about ) : '';
		$picture = '' !== $about['picture']
			? sprintf( '<img src="%s" alt="" loading="lazy" />', esc_url( $about['picture'] ) )
			: self::icon( $field, $about['kind'] );

		return sprintf(
			'<div class="field-kit__attachment" data-kind="%1$s" data-source="%2$s" data-name="%3$s">%4$s' .
			'<div class="field-kit__attachment-body"><span class="field-kit__attachment-icon">%5$s</span>' .
			'<div class="field-kit__attachment-text">' .
			'<span class="field-kit__attachment-name" title="%3$s"><span class="field-kit__attachment-name-start">%6$s</span><span class="field-kit__attachment-name-end">%7$s</span></span>%8$s' .
			'<span class="field-kit__attachment-meta"><span class="field-kit__attachment-file"%9$s>%3$s</span><span class="field-kit__attachment-details">%10$s</span></span>' .
			'</div>%11$s</div>%12$s%13$s</div>',
			esc_attr( $about['kind'] ),
			esc_attr( $about['source'] ),
			esc_attr( $about['name'] ),
			$input,
			$picture,
			esc_html( $title[0] ),
			esc_html( $title[1] ),
			$field->get( 'rename', false ) ? $this->label_input( $field, $label, $name, $about['name'] ) : '',
			'' === $label ? ' hidden' : '',
			esc_html( $about['meta'] ),
			$field->get( 'rename', false ) ? sprintf( '<button type="button" class="button-link field-kit__attachment-rename">%s</button>', Glyphs::get( 'edit' ) ) : '',
			self::checkboxes_html( $field, '' === $path ? '' : $about['kind'], $base, $row ),
			$extras
		);
	}

	/**
	 * What a row's other inputs are submitted as: its path's name, with
	 * the key in place of `path`.
	 *
	 * @param string $base What the path is submitted as.
	 * @param string $key  The key.
	 *
	 * @return string
	 */
	private static function named( string $base, string $key ): string {
		return (string) preg_replace( '/\[' . self::KEY . '\]$/', '[' . $key . ']', $base );
	}

	/**
	 * The checkboxes under a file: each hidden and sending nothing
	 * where the file is not of a kind it is offered for. Every one is under
	 * every file, the blank's too, so a file just put in a row has those for
	 * its kind once the script says what kind it is.
	 *
	 * @param Field                $field The list.
	 * @param string               $kind  The file's kind; '' for the blank.
	 * @param string               $base  What the path is submitted as.
	 * @param array<string, mixed> $row   What the row keeps.
	 *
	 * @return string
	 */
	private static function checkboxes_html( Field $field, string $kind, string $base, array $row ): string {
		$html = '';

		foreach ( self::checkboxes( $field ) as $key => $box ) {
			$offered = '' !== $kind && ( [] === $box['kinds'] || in_array( $kind, $box['kinds'], true ) );
			$name    = self::named( $base, $key );
			$off     = $offered ? '' : ' disabled';

			$html .= sprintf(
				'<label class="field-kit__attachment-checkbox" data-checkbox="%1$s" data-kinds="%2$s"%3$s%4$s>' .
				'<input type="hidden" name="%5$s" value="0"%6$s />' .
				'<input type="checkbox" class="field-kit__attachment-checkbox-input" name="%5$s" value="1"%7$s%6$s /> <span>%8$s</span></label>',
				esc_attr( $key ),
				esc_attr( implode( ' ', $box['kinds'] ) ),
				'' !== $box['tooltip'] ? ' title="' . esc_attr( $box['tooltip'] ) . '"' : '',
				$offered ? '' : ' hidden',
				esc_attr( $name ),
				$off,
				! empty( $row[ $key ] ) ? ' checked' : '',
				esc_html( $box['label'] )
			);
		}

		return $html;
	}

	/**
	 * The checkboxes the field was given, each with a label, a tooltip and
	 * the kinds it is offered for; one with no usable key, or a row's own,
	 * is left out.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, array{label: string, tooltip: string, kinds: string[]}>
	 */
	private static function checkboxes( Field $field ): array {
		$boxes = [];

		foreach ( (array) $field->get( 'checkboxes', [] ) as $key => $box ) {
			$key = sanitize_key( (string) $key );

			if ( '' === $key || in_array( $key, self::RESERVED, true ) || ! is_array( $box ) ) {
				continue;
			}

			$boxes[ $key ] = [
				'label'   => (string) ( $box['label'] ?? $key ),
				'tooltip' => (string) ( $box['tooltip'] ?? '' ),
				'kinds'   => array_values( array_filter( array_map( 'strval', (array) ( $box['kinds'] ?? [] ) ), 'strlen' ) ),
			];
		}

		return $boxes;
	}

	/**
	 * The box a file's own name is written in: out of sight until asked for.
	 *
	 * @param Field  $field The list.
	 * @param string $label The name it was given.
	 * @param string $name  What it is submitted as.
	 * @param string $file  What the file is called, said where it is empty.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function label_input( Field $field, string $label, string $name, string $file ): string {
		return sprintf(
			'<input type="text" class="field-kit__attachment-label" name="%1$s" value="%2$s" placeholder="%3$s" aria-label="%4$s" maxlength="%5$d" autocomplete="off" hidden />',
			esc_attr( $name ),
			esc_attr( $label ),
			esc_attr( $file ),
			esc_attr( $this->strings( $field )['label'] ),
			self::LABEL_MAX
		);
	}

	/**
	 * What a row says about a file: the plugin's account of it where it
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

			// How large it is, where that is known, and where it is kept.
			'meta'    => implode( ' · ', array_filter( [ (string) ( $given['meta'] ?? '' ), $labels[ $source ] ?? '' ], 'strlen' ) ),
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
	 * The place files are added, where a repeater has its add button.
	 *
	 * "Add files" is a `file_url` picker of its own whose value is never
	 * submitted: whatever the media library or a source puts in it becomes
	 * a row. Files dropped on the list are uploaded as that window uploads
	 * them, with the same `upload_params`. What the script needs to draw a
	 * row the way this class does rides on the bar.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function render_add_button( Field $field ): string {
		$strings = $this->strings( $field );

		$picker = new Attributes();
		$picker->add_class( 'field-kit__media', 'field-kit__media--file_url', 'field-kit__attachments-picker' );
		$picker->set( 'data-frame-title', $strings['frameTitle'] );
		$picker->set( 'data-choose-label', $strings['frameButton'] );
		$picker->set( 'data-returns', 'url' );
		$picker->set( 'data-multiple', '1' );
		$picker->set_if( $field->has( 'upload_params' ) && '' !== AbstractMediaType::upload_params( $field ), 'data-upload-params', AbstractMediaType::upload_params( $field ) );
		$picker->set_if( $field->has( 'accept' ), 'data-accept', implode( ',', array_map( 'strval', (array) $field->get( 'accept', [] ) ) ) );

		// Never submitted: no name.
		$value = new Attributes();
		$value->add_class( 'field-kit__media-value' );
		$value->set( 'type', 'hidden' );

		$bar = new Attributes();
		$bar->add_class( 'field-kit__attachments-bar' );
		$bar->set( 'data-attachments', (string) wp_json_encode( $this->script_config( $field ) ) );

		return sprintf(
			'<div%1$s><div class="field-kit__attachments-add">%2$s<span%3$s>' .
			'<input%7$s />' .
			'<button type="button" class="button-link field-kit__media-choose">%4$s</button> ' .
			'<span class="field-kit__attachments-drop" hidden>%5$s</span>%6$s</span></div>' .
			'<p class="field-kit__attachments-progress" role="status" hidden></p>' .
			'<p class="field-kit__attachments-error" role="alert" hidden></p></div>',
			$bar->render(),
			Glyphs::get( 'upload', [ 'class' => 'field-kit__attachments-add-icon' ] ),
			$picker->render(),
			esc_html( (string) $field->get( 'add_label', $strings['add'] ) ),
			esc_html( $strings['drop'] ),
			false === $field->get( 'sources', true ) ? '' : FileUrlType::source_buttons( $field ),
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

		return [
			'kinds'     => (array) $field->get( 'kinds', [] ),
			'icons'     => $icons,
			'locations' => self::locations( $field ),
			'shared'    => (bool) $field->get( 'shared', false ),
			'strings'   => $this->strings( $field ),
		];
	}

	/**
	 * The schemes besides the web's that are kept: the field's and its
	 * sources'.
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
			'add'         => __( 'Add files', 'sugarcommerce' ),
			'drop'        => __( 'or drop them here', 'sugarcommerce' ),
			'frameTitle'  => __( 'Choose files', 'sugarcommerce' ),
			'frameButton' => __( 'Add files', 'sugarcommerce' ),
			'label'       => __( 'Name', 'sugarcommerce' ),
			'download'    => __( 'download', 'sugarcommerce' ),
			/* translators: %s: a file's name */
			'remove'      => __( 'Remove %s', 'sugarcommerce' ),
			/* translators: %s: a file's name. {position} and {total} are replaced by the script and must be kept. */
			'reorder'     => __( 'Reorder %s, {position} of {total}', 'sugarcommerce' ),
			/* translators: %s: a file's name */
			'rename'      => __( 'Rename %s', 'sugarcommerce' ),
			/* translators: {name} and {percent} are replaced by the script and must be kept. */
			'uploading'   => __( 'Uploading {name}… {percent}%', 'sugarcommerce' ),
			/* translators: %s: a file's name */
			'failed'      => __( '%s could not be uploaded.', 'sugarcommerce' ),
			/* translators: %s: a file's name */
			'tooLarge'    => __( '%s is larger than this site allows.', 'sugarcommerce' ),
		];

		$given = array_filter( (array) $field->get( 'strings', [] ), 'is_string' );

		return array_merge( $defaults, array_intersect_key( $given, $defaults ) );
	}

	/**
	 * Coerce a submitted value: a row a path, in the order sent, each path
	 * as it may be stored and none of them twice, with the name it was given
	 * where files may be given one.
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
			$rows[]        = [ self::KEY => $path ] + $this->sanitize_label( $row, $field ) + self::sanitize_checkboxes( $row, $field );
		}

		return $this->apply_max_rows( $rows, $field );
	}

	/**
	 * The name a row's file was given, as it may be stored.
	 *
	 * @param mixed $row   What was sent for the row.
	 * @param Field $field The field.
	 *
	 * @return array<string, string> Nothing where none was sent: a list written
	 *                               by anything else leaves names as they are.
	 * @since 1.0.0
	 */
	private function sanitize_label( mixed $row, Field $field ): array {
		$label = is_array( $row ) && $field->get( 'rename', false ) ? ( $row[ self::LABEL ] ?? null ) : null;

		return is_scalar( $label ) ? [ self::LABEL => mb_substr( sanitize_text_field( (string) $label ), 0, self::LABEL_MAX ) ] : [];
	}

	/**
	 * A row's answers to the checkboxes, yes or no; only those it was sent.
	 *
	 * @param mixed $row   What was sent for the row.
	 * @param Field $field The field.
	 *
	 * @return array<string, bool> Nothing for a box the row did not
	 *                             answer: it is left as it was.
	 */
	private static function sanitize_checkboxes( mixed $row, Field $field ): array {
		$answers = [];

		foreach ( array_keys( self::checkboxes( $field ) ) as $key ) {
			if ( is_array( $row ) && array_key_exists( $key, $row ) && is_scalar( $row[ $key ] ) ) {
				$answers[ $key ] = (bool) filter_var( $row[ $key ], FILTER_VALIDATE_BOOLEAN );
			}
		}

		return $answers;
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
				'properties' => array_fill_keys( $field->get( 'rename', false ) ? [ self::KEY, self::LABEL ] : [ self::KEY ], [ 'type' => 'string' ] )
					+ array_fill_keys( array_keys( self::checkboxes( $field ) ), [ 'type' => 'boolean' ] ),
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
			[ 'accept', 'below', 'checkboxes', 'describe', 'icons', 'kinds', 'locations', 'paths', 'protocols', 'rename', 'sanitize_path', 'shared', 'sources', 'strings', 'upload_params' ]
		);
	}
}
