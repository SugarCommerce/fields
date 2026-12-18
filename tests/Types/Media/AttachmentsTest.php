<?php
/**
 * Attachments: a list of files, each drawn as what it is.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Media;

use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Icons\Icons;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Types\Nested\AttachmentsType;
use SugarCommerce\Fields\Utils\Runtime;
use PHPUnit\Framework\TestCase;

/**
 * The files are a repeater's rows, so what is submitted, reordered and
 * removed is the repeater's; these hold what the type adds -- how a file is
 * drawn, the name it may be given, the place more are added and what is kept.
 */
final class AttachmentsTest extends TestCase {

	/**
	 * Locations as a shop with a bucket and a private folder names them.
	 */
	private const LOCATIONS = [
		'storage' => [
			'label'    => 'Storage',
			'prefixes' => [ 's3://' ],
		],
		'local'   => [
			'label'    => 'This server',
			'prefixes' => [ 'https://shop.test/wp-content/uploads/private/' ],
			'plain'    => true,
		],
		'media'   => [
			'label'    => 'Media library',
			'prefixes' => [ 'https://shop.test/wp-content/uploads/' ],
			'pictures' => true,
		],
		'link'    => [ 'label' => 'Link' ],
	];

	protected function setUp(): void {
		$GLOBALS['fk_filters'] = [];
	}

	protected function tearDown(): void {
		$GLOBALS['fk_filters'] = [];
	}

	/**
	 * The list as a set draws it.
	 *
	 * @param array<int, array<string, string>> $rows   Stored rows.
	 * @param array<string, mixed>              $config Extra configuration.
	 *
	 * @return string
	 */
	private function render( array $rows, array $config = [] ): string {
		$set = new FieldSet(
			[
				'files' => array_merge( [
					'type' => 'attachments',
					'label' => 'Files',
					'locations' => self::LOCATIONS,
				], $config ),
			],
			new ArrayContext( [ 'files' => $rows ] ),
			''
		);

		return $set->render();
	}

	/**
	 * The field, for its type's helpers.
	 *
	 * @param array<string, mixed> $config Extra configuration.
	 *
	 * @return Field
	 */
	private function field( array $config = [] ): Field {
		$type = ( new Registry() )->get( 'attachments' );

		return new Field( 'files', $type, array_merge( $type->defaults(), [
			'input_name' => 'files',
			'locations' => self::LOCATIONS,
		], $config ), null );
	}

	public function test_a_row_is_its_file_carrying_the_path_in_a_hidden_input(): void {
		$html = $this->render( [ [ 'path' => 's3://packs/deep-house-kit-v2-stems-and-loops-extended.zip' ] ] );

		$this->assertStringContainsString( 'class="field-kit__repeater field-kit__attachments"', $html );
		$this->assertStringContainsString( '<input type="hidden" class="field-kit__attachment-path" id="files_row0_path" name="files[0][path]" value="s3://packs/deep-house-kit-v2-stems-and-loops-extended.zip" />', $html );
		$this->assertStringContainsString( 'data-kind="archive" data-source="storage" data-name="deep-house-kit-v2-stems-and-loops-extended.zip"', $html );
		$this->assertStringContainsString( '<span class="field-kit__attachment-name-start">deep-house-kit-v2-stems-and-loops-extended</span><span class="field-kit__attachment-name-end">.zip</span>', $html );
		$this->assertStringContainsString( Icons::render( 'heroicons-outline:archive-box' ), $html );

		// No size known: where it is kept, on its own.
		$this->assertStringContainsString( '<span class="field-kit__attachment-details">Storage</span>', $html );

		// Nobody may rename it until the field says so.
		$this->assertStringNotContainsString( 'field-kit__attachment-label', $html );
		$this->assertStringNotContainsString( 'field-kit__attachment-rename', $html );
	}

	public function test_it_is_not_drawn_as_a_one_field_list(): void {
		$html = $this->render( [] );

		// A panel has rules for a one-field list, and a file is not a line of one.
		$this->assertStringNotContainsString( 'field-kit__repeater--single', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater-add', $html );

		// The blank a new row is cloned from, and what an empty list says.
		$this->assertStringContainsString( 'name="files[-1][path]" value="" />', $html );
		$this->assertStringContainsString( 'data-name=""', $html );
		$this->assertStringContainsString( 'No files yet.', $html );
	}

	public function test_the_bar_offers_the_library_dropping_and_each_source(): void {
		add_filter(
			Runtime::hook( 'file_sources' ),
			static fn( array $sources ): array => $sources + [
				'bucket' => [
					'label'     => 'Choose from the bucket',
					'protocols' => [ 'S3' ],
				],
			]
		);

		$html = $this->render( [], [ 'upload_params' => [ 'private' => 1 ] ] );

		$this->assertMatchesRegularExpression( '/<span class="field-kit__media field-kit__media--file_url field-kit__attachments-picker"[^>]*data-multiple="1"[^>]*data-upload-params="\{&quot;private&quot;:&quot;1&quot;\}"/', $html );
		$this->assertStringContainsString( 'class="button-link field-kit__media-choose">Add files</button>', $html );

		// Said once the script knows somebody may upload.
		$this->assertStringContainsString( '<span class="field-kit__attachments-drop" hidden>or drop them here</span>', $html );
		$this->assertStringContainsString( 'data-source="bucket"', $html );
		$this->assertStringContainsString( '<span>Choose from the bucket</span>', $html );

		// An address is not typed.
		$this->assertStringNotContainsString( 'URL', $html );

		// The rules the script draws a new file by.
		preg_match( '/data-attachments="([^"]*)"/', $html, $match );

		$config = json_decode( html_entity_decode( $match[1] ), true );

		$this->assertSame( [ 'pdf' ], $config['kinds']['pdf'] );
		$this->assertStringContainsString( '<svg', $config['icons']['pdf'] );
		$this->assertTrue( $config['locations']['local']['plain'] );

		// None, when the field says so.
		$this->assertStringNotContainsString( 'data-source="bucket"', $this->render( [], [ 'sources' => false ] ) );
	}

	public function test_a_plugin_describes_a_file_and_adds_under_it(): void {
		$html = $this->render(
			[ [ 'path' => 'packs/kit.zip' ] ],
			[
				'describe' => static fn( string $path ): array => [
					'meta'    => '245 MB',
					'picture' => 'https://shop.test/cover.jpg',
					'row'     => 7,
				],
				'below'    => static fn( string $path, Field $field, array $about ): string => '<p class="mine">' . ( '' === $path ? 'blank' : $path . ' #' . $about['row'] ) . '</p>',
			]
		);

		$this->assertStringContainsString( '<span class="field-kit__attachment-details">245 MB · This server</span>', $html );
		$this->assertStringContainsString( '<span class="field-kit__attachment-icon"><img src="https://shop.test/cover.jpg" alt="" loading="lazy" /></span>', $html );
		$this->assertStringContainsString( '<p class="mine">packs/kit.zip #7</p></div>', $html );

		// The template has it too, so a new row does.
		$this->assertStringContainsString( '<p class="mine">blank</p>', $html );
	}

	public function test_a_file_may_be_given_a_name_of_its_own(): void {
		$rows = [
			[
				'path'  => 's3://packs/kit-v2-final.zip',
				'label' => 'The whole "kit"',
			],
			[ 'path' => 's3://packs/manual.pdf' ],
		];
		$html = $this->render( $rows, [ 'rename' => true ] );

		// Its name, with what the file is called under it.
		$this->assertStringContainsString( '<span class="field-kit__attachment-name-start">The whole &quot;kit&quot;</span><span class="field-kit__attachment-name-end"></span>', $html );
		$this->assertStringContainsString( '<span class="field-kit__attachment-file">kit-v2-final.zip</span>', $html );
		$this->assertStringContainsString( 'class="field-kit__attachment-label" name="files[0][label]" value="The whole &quot;kit&quot;" placeholder="kit-v2-final.zip"', $html );

		// One with none is called what it is, said once.
		$this->assertStringContainsString( 'name="files[1][label]" value="" placeholder="manual.pdf"', $html );
		$this->assertStringContainsString( '<span class="field-kit__attachment-file" hidden>manual.pdf</span>', $html );
		$this->assertStringContainsString( 'name="files[-1][label]"', $html );
	}

	public function test_a_name_is_kept_beside_its_path(): void {
		$type = ( new Registry() )->get( 'attachments' );
		$sent = [
			[
				'path'  => 'https://cdn.example.test/kit.zip',
				'label' => ' <b>The kit</b> ' . str_repeat( 'x', 300 ),
			],
			[
				'path'  => 'https://cdn.example.test/manual.pdf',
				'label' => '',
			],
			[ 'path' => 'https://cdn.example.test/notes.txt' ],
		];
		$kept = $type->sanitize( $sent, $this->field( [ 'rename' => true ] ) );

		$this->assertStringStartsWith( 'The kit xxx', $kept[0]['label'] );
		$this->assertSame( 200, mb_strlen( $kept[0]['label'] ) );

		// Emptied is a name taken away; not sent at all says nothing about it.
		$this->assertSame( '', $kept[1]['label'] );
		$this->assertArrayNotHasKey( 'label', $kept[2] );

		// And none where files are not renamed.
		$this->assertArrayNotHasKey( 'label', $type->sanitize( $sent, $this->field() )[0] );
		$this->assertArrayNotHasKey( 'label', $type->schema( $this->field() )['items']['properties'] );
		$this->assertArrayHasKey( 'label', $type->schema( $this->field( [ 'rename' => true ] ) )['items']['properties'] );
	}

	public function test_a_checkbox_is_under_each_file_of_its_kind(): void {
		$rows   = [
			[
				'path'     => 's3://packs/manual.pdf',
				'my_stamp' => true,
			],
			[ 'path' => 's3://packs/kit.zip' ],
		];
		$boxes  = [
			'my_stamp' => [
				'label'   => 'Stamp each page',
				'tooltip' => 'Each buyer gets their own copy.',
				'kinds'   => [ 'pdf' ],
			],
			'my_any'   => [ 'label' => 'Count downloads' ],
			'label'    => [ 'label' => 'A row keeps its own name: never a box' ],
		];
		$html   = $this->render( $rows, [ 'checkboxes' => $boxes ] );
		$box    = fn( int $row, string $key ): string => (string) ( preg_match( '#<label class="field-kit__attachment-checkbox" data-checkbox="' . $key . '"[^>]*><input type="hidden" name="files\[' . $row . '\]\[' . $key . '\]".*?</label>#', $html, $m ) ? $m[0] : '' );

		// Under the PDF, ticked as its row says, with a "no" sent unticked.
		$this->assertStringContainsString( 'data-kinds="pdf" title="Each buyer gets their own copy.">', $box( 0, 'my_stamp' ) );
		$this->assertStringContainsString( '<input type="hidden" name="files[0][my_stamp]" value="0" />', $box( 0, 'my_stamp' ) );
		$this->assertStringContainsString( 'name="files[0][my_stamp]" value="1" checked />', $box( 0, 'my_stamp' ) );

		// Not under the zip: hidden, and sending nothing.
		$this->assertStringContainsString( ' hidden>', $box( 1, 'my_stamp' ) );
		$this->assertStringContainsString( 'value="0" disabled />', $box( 1, 'my_stamp' ) );

		// One naming no kind is under every file, unticked where unsaid.
		$this->assertStringContainsString( 'name="files[1][my_any]" value="1" />', $box( 1, 'my_any' ) );
		$this->assertStringNotContainsString( ' hidden>', $box( 1, 'my_any' ) );
		$this->assertStringNotContainsString( 'disabled', $box( 1, 'my_any' ) );

		// The blank a new row is made from has them all, put away.
		$this->assertStringContainsString( 'disabled', $box( -1, 'my_any' ) );
		$this->assertStringContainsString( ' hidden>', $box( -1, 'my_stamp' ) );

		$this->assertStringNotContainsString( 'data-checkbox="label"', $html );
	}

	public function test_a_checkbox_is_kept_in_its_row(): void {
		$type  = ( new Registry() )->get( 'attachments' );
		$field = $this->field( [ 'checkboxes' => [ 'my_stamp' => [ 'kinds' => [ 'pdf' ] ], 'path' => [] ] ] );
		$sent  = [
			[
				'path'     => 'https://cdn.example.test/manual.pdf',
				'my_stamp' => '1',
			],
			[
				'path'     => 'https://cdn.example.test/guide.pdf',
				'my_stamp' => '0',
			],
			[ 'path' => 'https://cdn.example.test/notes.pdf' ],
			[
				'path'     => 'https://cdn.example.test/other.pdf',
				'my_stamp' => [ 'not' => 'an answer' ],
				'my_other' => '1',
			],
		];
		$kept  = $type->sanitize( $sent, $field );

		$this->assertTrue( $kept[0]['my_stamp'] );
		$this->assertFalse( $kept[1]['my_stamp'] );

		// Not sent, or not an answer, says nothing: the plugin keeps what it had.
		$this->assertArrayNotHasKey( 'my_stamp', $kept[2] );
		$this->assertSame( [ 'path' => 'https://cdn.example.test/other.pdf' ], $kept[3] );

		$this->assertSame( [ 'type' => 'boolean' ], $type->schema( $field )['items']['properties']['my_stamp'] );
		$this->assertSame( [ 'type' => 'string' ], $type->schema( $field )['items']['properties']['path'] );
	}

	public function test_a_list_says_whether_its_files_are_shared(): void {
		$this->assertStringContainsString( '&quot;shared&quot;:true', $this->render( [], [ 'shared' => true ] ) );
		$this->assertStringContainsString( '&quot;shared&quot;:false', $this->render( [] ) );
	}

	public function test_where_a_path_says_its_file_is_kept(): void {
		$field = $this->field();

		$this->assertSame( 'storage', AttachmentsType::location_of( $field, 's3://bucket/kit.zip' ) );
		$this->assertSame( 'local', AttachmentsType::location_of( $field, 'http://shop.test/wp-content/uploads/private/kit.zip' ) );
		$this->assertSame( 'local', AttachmentsType::location_of( $field, 'packs/kit.zip' ) );
		$this->assertSame( 'media', AttachmentsType::location_of( $field, 'https://shop.test/wp-content/uploads/2026/kit.zip' ) );
		$this->assertSame( 'link', AttachmentsType::location_of( $field, 'https://cdn.example.test/kit.zip' ) );
	}

	public function test_a_name_and_its_kind(): void {
		$field = $this->field();

		$this->assertSame( 'kit pack.zip', AttachmentsType::name_of( 'https://cdn.example.test/a/kit%20pack.zip?sig=1#x' ) );
		$this->assertSame( 'pdf', AttachmentsType::kind_of( $field, 'Manual.PDF' ) );
		$this->assertSame( 'file', AttachmentsType::kind_of( $field, 'README' ) );
		$this->assertSame( 'file', AttachmentsType::kind_of( $field, 'thing.unknown' ) );
	}

	public function test_a_name_is_split_for_cutting_in_the_middle(): void {
		$this->assertSame( [ 'deep-house-kit', '.zip' ], AttachmentsType::split_name( 'deep-house-kit.zip' ) );
		$this->assertSame( [ 'archive.tar', '.gz' ], AttachmentsType::split_name( 'archive.tar.gz' ) );
		$this->assertSame( [ '8a3f2c', '' ], AttachmentsType::split_name( '8a3f2c' ) );
		$this->assertSame( [ 'a-long-name-with-no-exten', 'sion-x' ], AttachmentsType::split_name( 'a-long-name-with-no-extension-x' ) );
		$this->assertSame( [ '.htaccess', '' ], AttachmentsType::split_name( '.htaccess' ) );
		$this->assertSame( [ 'Schlüssel für Ä', '.zip' ], AttachmentsType::split_name( 'Schlüssel für Ä.zip' ) );
		$this->assertSame( [ '', '' ], AttachmentsType::split_name( '' ) );
	}

	public function test_what_is_kept(): void {
		$type = ( new Registry() )->get( 'attachments' );
		$sent = [
			[ 'path' => 'https://cdn.example.test/kit.zip' ],
			[ 'path' => 'https://cdn.example.test/kit.zip' ],
			[ 'path' => 'javascript:alert(1)' ],
			[ 'path' => 's3://bucket/kit.zip' ],
			[ 'path' => 'packs/kit.zip' ],
			[ 'path' => '' ],
		];

		// The web's links, once each; nothing else without saying so.
		$this->assertSame(
			[ [ 'path' => 'https://cdn.example.test/kit.zip' ] ],
			$type->sanitize( $sent, $this->field() )
		);

		$this->assertSame(
			[
				[ 'path' => 'https://cdn.example.test/kit.zip' ],
				[ 'path' => 's3://bucket/kit.zip' ],
				[ 'path' => 'packs/kit.zip' ],
			],
			$type->sanitize( $sent, $this->field( [
				'protocols' => [ 's3' ],
				'paths' => true,
			] ) )
		);

		// The field's own rule, where it has one; and its limit.
		$this->assertSame(
			[ [ 'path' => 'HTTPS://CDN.EXAMPLE.TEST/KIT.ZIP' ] ],
			$type->sanitize(
				$sent,
				$this->field(
					[
						'sanitize_path' => static fn( $value ): string => is_string( $value ) && str_starts_with( $value, 'https' ) ? strtoupper( $value ) : '',
						'max_rows'      => 1,
					]
				)
			)
		);

		$this->assertSame( [], $type->sanitize( 'nope', $this->field() ) );
	}

	public function test_it_needs_the_media_window(): void {
		$this->assertContains( 'media-views', ( new Registry() )->get( 'attachments' )->dependencies()['scripts'] );
	}
}
