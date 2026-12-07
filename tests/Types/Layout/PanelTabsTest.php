<?php
/**
 * Panel tab tests.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Layout;

use SugarCommerce\Fields\Support\PanelTabs;
use PHPUnit\Framework\TestCase;

/**
 * A tab list that is a row of divs and a click handler gives someone using a
 * keyboard a set of things that look like buttons, announce as nothing, and
 * do not respond to the arrow keys every other tab list in the admin does.
 *
 * So most of what is asserted here is the ARIA tabs pattern, which is the
 * part that is invisible when it is right and invisible when it is wrong.
 */
final class PanelTabsTest extends TestCase {

	/**
	 * Two panels to render.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function panels(): array {
		return [
			'files' => [
				'label'   => 'Files',
				'icon'    => 'media-default',
				'content' => '<p>File fields</p>',
			],
			'notes' => [
				'label'   => 'Notes',
				'content' => '<p>Note fields</p>',
			],
		];
	}

	/**
	 * No panels renders nothing.
	 */
	public function test_no_panels_renders_nothing(): void {
		$this->assertSame( '', PanelTabs::render( 'box', [] ) );
	}

	/**
	 * It is a tab list, and says which way it runs.
	 */
	public function test_it_is_an_orientated_tablist(): void {
		$html = PanelTabs::render( 'box', $this->panels() );

		$this->assertStringContainsString( 'role="tablist"', $html );
		$this->assertStringContainsString( 'aria-orientation="vertical"', $html );
		$this->assertSame( 2, substr_count( $html, 'role="tab"' ) );
		$this->assertSame( 2, substr_count( $html, 'role="tabpanel"' ) );
	}

	/**
	 * Each tab controls a panel, and each panel is named by its tab.
	 *
	 * Both halves of the association, because one without the other is a
	 * panel nobody can find or a panel with no name.
	 */
	public function test_tabs_and_panels_point_at_each_other(): void {
		$html = PanelTabs::render( 'box', $this->panels() );

		$this->assertStringContainsString( 'id="box-tab-files"', $html );
		$this->assertStringContainsString( 'aria-controls="box-panel-files"', $html );
		$this->assertStringContainsString( 'id="box-panel-files"', $html );
		$this->assertStringContainsString( 'aria-labelledby="box-tab-files"', $html );
	}

	/**
	 * The first panel is the open one, and the rest are hidden.
	 */
	public function test_the_first_panel_is_open(): void {
		$html = PanelTabs::render( 'box', $this->panels() );

		$this->assertSame( 1, substr_count( $html, 'aria-selected="true"' ) );
		$this->assertSame( 1, substr_count( $html, 'aria-selected="false"' ) );

		// The bare `hidden` attribute, not display:none in a stylesheet: a
		// panel hidden only by CSS is still read out. Matched precisely,
		// because aria-hidden on the icon contains the same word.
		$this->assertSame( 1, preg_match_all( '/\shidden(?=[\s>])/', $html ) );
	}

	/**
	 * One tab is in the tab order at a time.
	 *
	 * Arrow keys move between tabs; Tab leaves the list. Without this,
	 * reaching the panel from the first tab means tabbing through every
	 * other tab first.
	 */
	public function test_only_the_selected_tab_is_in_the_tab_order(): void {
		$html = PanelTabs::render( 'box', $this->panels() );

		preg_match_all( '/role="tab"[^>]*tabindex="(-?\d)"/', $html, $order );

		$this->assertSame( [ '0', '-1' ], $order[1] );
	}

	/**
	 * A panel is focusable, so leaving the tab list lands somewhere.
	 */
	public function test_a_panel_is_focusable(): void {
		$html = PanelTabs::render( 'box', $this->panels() );

		$this->assertMatchesRegularExpression( '/role="tabpanel"[^>]*tabindex="0"/', $html );
	}

	/**
	 * A tab is its label. It carries no glyph, even when one is offered.
	 *
	 * WordPress draws no icon on .nav-tab anywhere in its own admin, and a
	 * row of icons above a row of words is the same list twice — it is what
	 * made this read as a toolbar borrowed from another application.
	 */
	public function test_a_tab_renders_no_icon(): void {
		$html = PanelTabs::render( 'box', $this->panels() );

		$this->assertStringNotContainsString( 'dashicons', $html );
		$this->assertStringContainsString( '>Files</span>', $html );
	}

	/**
	 * A label is escaped; content is markup the caller already built.
	 */
	public function test_a_label_is_escaped(): void {
		$html = PanelTabs::render(
			'box',
			[ 'x' => [ 'label' => '<script>alert(1)</script>' ] ]
		);

		$this->assertStringNotContainsString( '<script', $html );
	}

	/**
	 * The selection follows the user's admin colour scheme.
	 *
	 * Being blue because blue is what core happened to ship with is the thing
	 * every one of these components has had to be corrected on.
	 */
	public function test_the_selection_uses_the_admin_theme_colour(): void {
		$css = (string) file_get_contents( dirname( __DIR__, 3 ) . '/assets/css/field-kit.css' );

		preg_match(
			'/\.field-kit__panel-tab\[aria-selected="true"\]\s*\{([^}]*)\}/',
			$css,
			$rule
		);

		$this->assertNotEmpty( $rule, 'The selected tab has no rule.' );
		$this->assertStringContainsString( '--wp-admin-theme-color', $rule[1] );
	}

	/**
	 * A switch runs across, and hides nothing itself: without the script
	 * every set shows, each under a heading of its own.
	 */
	public function test_a_switch_hides_nothing_until_the_script_takes_over(): void {
		$html = PanelTabs::render( 'keys', $this->panels(), [ 'appearance' => 'switch' ] );

		$this->assertStringContainsString( 'field-kit__panel-tabs--switch', $html );
		$this->assertStringContainsString( 'aria-orientation="horizontal"', $html );
		$this->assertSame( 0, preg_match_all( '/\shidden(?=[\s>])/', $html ) );
		$this->assertSame( 2, substr_count( $html, 'class="field-kit__panel-heading"' ) );

		// The rail is as it was: its panels hidden, no headings.
		$rail = PanelTabs::render( 'box', $this->panels() );

		$this->assertSame( 1, preg_match_all( '/\shidden(?=[\s>])/', $rail ) );
		$this->assertStringNotContainsString( 'field-kit__panel-heading', $rail );
	}

	/**
	 * The tab open first can be any of them, and only it is in the tab
	 * order and marked chosen.
	 */
	public function test_the_selected_tab_can_be_named(): void {
		$html = PanelTabs::render( 'keys', $this->panels(), [ 'selected' => 'notes' ] );

		$this->assertMatchesRegularExpression( '/id="keys-tab-notes"[^>]*aria-selected="true"[^>]*tabindex="0"/', $html );
		$this->assertMatchesRegularExpression( '/id="keys-tab-files"[^>]*aria-selected="false"[^>]*tabindex="-1"/', $html );
		$this->assertMatchesRegularExpression( '/class="field-kit__panel-body is-selected" id="keys-panel-notes"/', $html );
		$this->assertMatchesRegularExpression( '/id="keys-panel-files"[^>]*hidden/', $html );

		// A slug that is not a panel falls back to the first.
		$this->assertMatchesRegularExpression( '/id="x-tab-files"[^>]*aria-selected="true"/', PanelTabs::render( 'x', $this->panels(), [ 'selected' => 'nope' ] ) );
	}

	/**
	 * Each tab says how its set stands -- a dot in its tone and a word --
	 * on the tab and on the heading the panel has without the script, and
	 * a panel can open with a line of its own.
	 */
	public function test_a_tab_carries_its_state(): void {
		$panels                    = $this->panels();
		$panels['files']['status'] = [
			'label' => 'Connected',
			'tone'  => 'success',
		];
		$panels['notes']['status'] = static fn(): array => [
			'label' => 'Needs <keys>',
			'tone'  => 'bogus',
		];
		$panels['notes']['description'] = 'Find them <a href="https://example.test">here</a>.<script>x</script>';

		$html = PanelTabs::render( 'keys', $panels, [ 'appearance' => 'switch' ] );

		$this->assertSame( 2, substr_count( $html, '<span class="field-kit__panel-tab-status field-kit__panel-tab-status--success">Connected</span>' ) );
		$this->assertStringContainsString( 'field-kit__panel-tab-status--neutral">Needs &lt;keys&gt;</span>', $html );
		$this->assertMatchesRegularExpression( '/<button[^>]*id="keys-tab-files"[^>]*>.*?Connected<\/span><\/button>/s', $html );
		$this->assertStringContainsString( '<div class="field-kit__panel-description">Find them <a href="https://example.test">here</a>.', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertSame( '', PanelTabs::status( null ) );
		$this->assertSame( '', PanelTabs::status( [ 'label' => '' ] ) );
	}
}
