<?php
/**
 * The file uploader's markup.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Rendering;

use PHPUnit\Framework\TestCase;
use SugarCommerce\Fields\Icons\Icons;
use SugarCommerce\Fields\Uploader;

require_once dirname( __DIR__ ) . '/stubs/Assets.php';
require_once dirname( __DIR__ ) . '/stubs/Uploads.php';

/**
 * Drawn with the limits on it for the script, its script and stylesheet
 * enqueued under one handle, files already there handed over, and what the
 * script says written with the limits in it.
 */
final class UploaderTest extends TestCase {

	protected function setUp(): void {
		Icons::reset();
		$GLOBALS['fk_registered']      = [];
		$GLOBALS['fk_enqueued_styles'] = [];
	}

	public function test_it_is_drawn_with_its_limits_and_its_files_are_enqueued(): void {
		$html = Uploader::markup(
			[
				'id'        => 'up-test',
				'name'      => 'photos',
				'label'     => 'Add <b>photos</b>',
				'accept'    => [ 'image/jpeg', ' image/png', '' ],
				'max_files' => 4,
				'max_size'  => 8 * 1048576,
				'endpoint'  => 'https://example.org/wp-json/x/v1/files',
				'field'     => 'photo',
				'existing'  => [
					[
						'id'  => 12,
						'url' => 'https://example.org/a.jpg',
					],
					'not a file',
				],
			]
		);

		$this->assertContains( Uploader::id(), $GLOBALS['fk_registered']['enqueued'] );
		$this->assertContains( Uploader::id(), $GLOBALS['fk_enqueued_styles'] );

		$this->assertStringContainsString( 'data-sugarcommerce-uploader="' . Uploader::id() . '"', $html, 'The box names its copy of the kit.' );
		$this->assertStringContainsString( 'data-max-files="4"', $html );
		$this->assertStringContainsString( 'data-max-size="' . ( 8 * 1048576 ) . '"', $html );
		$this->assertStringContainsString( 'data-accept="image/jpeg,image/png"', $html );
		$this->assertStringContainsString( 'data-endpoint="https://example.org/wp-json/x/v1/files"', $html );
		$this->assertStringContainsString( 'data-field="photo"', $html );
		$this->assertStringContainsString( 'name="photos"', $html );
		$this->assertStringContainsString( ' multiple', $html );
		$this->assertStringContainsString( 'Add &lt;b&gt;photos&lt;/b&gt;', $html, 'The words are text.' );

		// The browse control is a real button, the input is labelled, and
		// what happens is said politely.
		$this->assertMatchesRegularExpression( '/<button type="button"[^>]*data-sugarcommerce-uploader-browse/', $html );
		$this->assertStringContainsString( 'id="up-test" name="photos"', $html );
		$this->assertStringContainsString( 'aria-labelledby="up-test-label"', $html );
		$this->assertMatchesRegularExpression( '/role="status" aria-live="polite"/', $html );

		// The kit's own icons: the upload drawing, and the remove button's
		// handed to the script.
		$this->assertStringContainsString( 'sugarcommerce-uploader__icon', $html );
		preg_match( '/data-remove-icon="([^"]*)"/', $html, $icon );
		$this->assertStringStartsWith( '<svg', html_entity_decode( $icon[1] ) );

		// Only real files are handed over.
		preg_match( '/data-existing="([^"]*)"/', $html, $existing );
		$this->assertSame(
			[
				[
					'id'  => 12,
					'url' => 'https://example.org/a.jpg',
				],
			],
			json_decode( html_entity_decode( $existing[1] ), true )
		);

		// The words the script says, the limits in them.
		preg_match( '/data-messages="([^"]*)"/', $html, $messages );
		$words = json_decode( html_entity_decode( $messages[1] ), true );
		$this->assertSame( 'Too big: 8 MB at most.', $words['too_big'] );
		$this->assertSame( 'Only 4 files can be added.', $words['too_many'] );
	}

	public function test_one_file_is_not_multiple_and_the_server_sets_the_size(): void {
		$html = Uploader::markup( [ 'max_files' => 1 ] );

		$this->assertStringContainsString( 'data-max-files="1"', $html );
		$this->assertStringNotContainsString( ' multiple', $html );
		$this->assertStringContainsString( 'data-max-size="' . ( 2 * 1048576 ) . '"', $html );
		$this->assertMatchesRegularExpression( '/id="sugarcommerce-uploader-\d+"/', $html );
	}
}
