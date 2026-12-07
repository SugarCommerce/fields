<?php
/**
 * A field's visual editor is drawn in core's styles, not the theme's.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Text;

use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Types\Text\WysiwygType;
use PHPUnit\Framework\TestCase;

/**
 * A theme's editor styles are written for the block editor, which defines
 * the --wp--preset-- values they use. TinyMCE does not: a theme's
 * `::selection` in var(--wp--preset--color--accent) came out transparent,
 * and selected text in an email's Body could not be seen to be selected.
 */
final class WysiwygStylesTest extends TestCase {

	private const CORE = 'https://example.test/wp-includes/css/dashicons.min.css?ver=7,https://example.test/wp-includes/js/tinymce/skins/wordpress/wp-content.css?ver=7';

	private const THEME = [
		'https://example.test/wp-content/themes/grid/assets/css/grid.css',
		'https://example.test/wp-content/themes/grid/assets/css/editor.css',
	];

	/**
	 * Start each test with core's stylesheets, the theme's added after them.
	 */
	protected function setUp(): void {
		$GLOBALS['fk_editor_styles'] = self::THEME;
		$GLOBALS['fk_mce_css']       = self::CORE . ',' . implode( ',', self::THEME ) . ',https://example.test/plugin/mce.css';
		$GLOBALS['fk_mce_init']      = [];
	}

	/**
	 * Leave nothing behind for the next test.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['fk_editor_styles'], $GLOBALS['fk_mce_css'], $GLOBALS['fk_mce_init'] );
	}

	/**
	 * Render one editor.
	 *
	 * @param array<string, mixed> $config Field configuration.
	 */
	private function render( array $config = [] ): void {
		$set = new FieldSet(
			[
				'body' => array_merge( [
					'type' => 'wysiwyg',
					'label' => 'Body',
				], $config ),
			],
			new ArrayContext(),
			''
		);

		$set->render_field( $set->field( 'body' ) );
	}

	/**
	 * The theme's sheets are taken out; core's and a plugin's stay.
	 */
	public function test_the_editor_is_drawn_without_the_theme_styles(): void {
		$this->render();

		$this->assertSame(
			self::CORE . ',https://example.test/plugin/mce.css',
			$GLOBALS['fk_mce_init']['body']['content_css']
		);
	}

	/**
	 * The short toolbar's editor too.
	 */
	public function test_a_teeny_editor_too(): void {
		$this->render( [ 'teeny' => true ] );

		$this->assertStringNotContainsString( '/themes/', $GLOBALS['fk_mce_init']['body']['content_css'] );
	}

	/**
	 * The filter is there for the one call: another editor on the screen
	 * keeps what it was given.
	 */
	public function test_no_filter_is_left_attached(): void {
		$this->render();

		$this->assertSame( [], $GLOBALS['fk_filters']['tiny_mce_before_init'] ?? [] );
		$this->assertSame( [], $GLOBALS['fk_filters']['teeny_mce_before_init'] ?? [] );
	}

	/**
	 * A comma in a theme sheet's URL is written %2C, as core writes it.
	 */
	public function test_a_comma_in_a_url_is_matched_as_core_spells_it(): void {
		$this->assertSame(
			'a.css,b.css',
			WysiwygType::without_theme_styles( 'a.css, theme.css?family=A%2CB ,b.css', [ 'theme.css?family=A,B' ] )
		);
	}
}
