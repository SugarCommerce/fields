<?php
/**
 * A file address field's media library: its words, the kind of file it
 * shows, and several files at once in a repeater, one a row.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Rendering;

use PHPUnit\Framework\TestCase;
use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Icons\Icons;

/**
 * `frame_title`, `frame_button` and `library` reach the script that opens the
 * library; `multiple` `rows` does only in a repeater's row, the one place a
 * file can be given a row of its own.
 */
final class FileUrlRowsTest extends TestCase {

	protected function setUp(): void {
		Icons::reset();
		$GLOBALS['fk_enqueued_styles'] = [];
	}

	/**
	 * A field set with a file address alone and the same in a repeater.
	 *
	 * @return string The markup.
	 */
	private function draw(): string {
		$file = [
			'type'         => 'file_url',
			'label'        => 'File',
			'library'      => 'audio',
			'frame_title'  => 'Choose audio',
			'frame_button' => 'Add to the product',
			'multiple'     => 'rows',
		];

		return ( new FieldSet(
			[
				'file'   => $file,
				'tracks' => [
					'type'   => 'repeater',
					'label'  => 'Tracks',
					'fields' => [ 'url' => $file ],
				],
			],
			new ArrayContext( [ 'tracks' => [ [ 'url' => 'https://example.test/a.mp3' ] ] ] ),
			''
		) )->render();
	}

	public function test_the_library_is_told_its_words_and_kind(): void {
		$html = $this->draw();

		$this->assertSame( 3, substr_count( $html, 'data-frame-title="Choose audio"' ), 'Alone, in the row and in the new row\'s template.' );
		$this->assertSame( 3, substr_count( $html, 'data-choose-label="Add to the product"' ) );
		$this->assertSame( 3, substr_count( $html, 'data-mime-type="audio"' ) );
	}

	public function test_several_at_once_are_rows_only_in_a_repeater(): void {
		$html = $this->draw();

		// The row and the template; not the field alone, which has no row
		// to give a file.
		$this->assertSame( 2, substr_count( $html, 'data-multiple="rows"' ) );
		$this->assertDoesNotMatchRegularExpression( '/data-multiple="rows"[^>]*>\s*<input[^>]*name="file"/', $html );
	}

	public function test_without_them_the_defaults(): void {
		$html = ( new FieldSet(
			[
				'file' => [
					'type'  => 'file_url',
					'label' => 'File',
				],
			],
			new ArrayContext( [] ),
			''
		) )->render();

		$this->assertStringContainsString( 'data-frame-title="Choose a file"', $html );
		$this->assertStringNotContainsString( 'data-multiple', $html );
		$this->assertStringNotContainsString( 'data-mime-type', $html );
		$this->assertStringNotContainsString( 'data-choose-label', $html );
	}
}
