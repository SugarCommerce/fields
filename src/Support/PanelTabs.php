<?php
/**
 * Panel Tabs
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Support;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Utils\Runtime;

/**
 * A list of tabs down one side and a panel beside them.
 *
 * The shape EDD's download metabox uses and the one flyouts wants: a handful
 * of named sections — Files, Notes, Prices — where only one
 * is on screen and the rest are one click away. It is the right answer when a
 * metabox holds four unrelated groups of fields and the wrong one when it
 * holds six related ones, which is why it is a layout a caller chooses rather
 * than the only one on offer.
 *
 * It is here rather than in a metabox library because two callers already
 * want it, and because getting the accessible half right is the part nobody
 * wants to write twice.
 *
 * That half is the ARIA tabs pattern, and it is not decoration. A `<div>` and
 * a click handler gives someone using a keyboard a list of things that look
 * like buttons, announce as nothing, and cannot be moved between with the
 * arrow keys every other tab list in the admin responds to. What is here:
 *
 * - `role="tablist"`, `aria-orientation="vertical"`, each tab `role="tab"`
 *   with `aria-selected` and `aria-controls`.
 * - One tab in the tab order at a time — the selected one — so tabbing out of
 *   the list goes to the panel rather than through every other tab first.
 * - Each panel `role="tabpanel"`, named by its tab, and focusable so moving
 *   into it has somewhere to land.
 *
 * The colours are core's: `--wp-admin-theme-color` for the selection, so the
 * component follows whatever scheme the user picked rather than being blue
 * because blue is what core happened to ship with.
 *
 * The other appearance, `switch`, is a row of segments across the top of
 * the panel -- two or three sets of the same fields, one shown at a time,
 * such as a gateway's test and live keys. A tab can carry a state beside
 * its label (a dot and a word: "Connected"), so the set not on screen still
 * says how it stands, and a line at the top of its panel. Without the
 * script nothing is hidden: every panel is drawn under its own heading, one
 * after the other, and the segments are not drawn at all.
 *
 * @since 1.0.0
 */
final class PanelTabs {

	/**
	 * The tones a tab's state can be drawn in.
	 *
	 * @var string[]
	 */
	private const array TONES = [ 'success', 'warning', 'error', 'info', 'neutral' ];

	/**
	 * Render a tabbed panel.
	 *
	 * @param string                                                                                                   $id     Base id for the tabs and panels.
	 * @param array<string, array{label?: string, content?: string, status?: mixed, description?: string}> $panels Panels, keyed by slug:
	 *                                                                                                                         a `status` (a word, or `label` and `tone`) beside
	 *                                                                                                                         the label and a `description` atop the panel.
	 * @param array{appearance?: string, selected?: string}                                                          $args   `appearance`, `rail` (the default) or `switch`;
	 *                                                                                                                         `selected`, the slug open first (the first
	 *                                                                                                                         panel when it names none).
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function render( string $id, array $panels, array $args = [] ): string {
		if ( [] === $panels ) {
			return '';
		}

		$is_switch = 'switch' === ( $args['appearance'] ?? '' );
		$selected = (string) ( $args['selected'] ?? '' );
		$selected = isset( $panels[ $selected ] ) ? $selected : (string) array_key_first( $panels );
		$tabs     = '';
		$body     = '';

		foreach ( $panels as $slug => $panel ) {
			$slug     = (string) $slug;
			$chosen   = $slug === $selected;
			$tab_id   = sprintf( '%s-tab-%s', $id, $slug );
			$panel_id = sprintf( '%s-panel-%s', $id, $slug );
			$panel    = (array) $panel;

			$tabs .= self::tab( $tab_id, $panel_id, $panel, $chosen );
			$body .= self::panel( $tab_id, $panel_id, $panel, $chosen, $is_switch );
		}

		return sprintf(
			'<div class="field-kit__panel-tabs%s"' . Runtime::stamp() . ' data-tabs="%s">' .
			'<div class="field-kit__panel-tablist" role="tablist" aria-orientation="%s">%s</div>' .
			'<div class="field-kit__panel-bodies">%s</div>' .
			'</div>',
			$is_switch ? ' field-kit__panel-tabs--switch' : '',
			esc_attr( $id ),
			$is_switch ? 'horizontal' : 'vertical',
			$tabs,
			$body
		);
	}

	/**
	 * A tab's state, as a dot and a word.
	 *
	 * @param mixed $status A word, an array of `label` and `tone`, or a
	 *                      closure returning either.
	 *
	 * @return string Safe markup; empty for none.
	 * @since 1.0.0
	 */
	public static function status( mixed $status ): string {
		if ( $status instanceof \Closure ) {
			$status = $status();
		}

		$label = is_array( $status ) ? (string) ( $status['label'] ?? '' ) : ( is_string( $status ) ? $status : '' );
		$tone  = is_array( $status ) ? (string) ( $status['tone'] ?? '' ) : '';

		if ( '' === $label ) {
			return '';
		}

		return sprintf(
			'<span class="field-kit__panel-tab-status field-kit__panel-tab-status--%s">%s</span>',
			esc_attr( in_array( $tone, self::TONES, true ) ? $tone : 'neutral' ),
			esc_html( $label )
		);
	}

	/**
	 * One tab.
	 *
	 * @param string               $tab_id   The tab's id.
	 * @param string               $panel_id The panel it controls.
	 * @param array<string, mixed> $panel    Panel configuration.
	 * @param bool                 $selected Whether it is the selected tab.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function tab( string $tab_id, string $panel_id, array $panel, bool $selected ): string {
		$button = new Attributes();
		$button->set( 'type', 'button' );
		$button->set( 'id', $tab_id );
		$button->add_class( 'field-kit__panel-tab' );
		$button->set_if( $selected, 'class', 'is-active' );
		$button->set( 'role', 'tab' );
		$button->set( 'aria-selected', $selected ? 'true' : 'false' );
		$button->set( 'aria-controls', $panel_id );

		// Only the selected tab is in the tab order. Arrow keys move between
		// them, which is what a tab list is for — tabbing through all six to
		// reach the panel is what happens without this.
		$button->set( 'tabindex', $selected ? '0' : '-1' );

		/*
		 * No icon. A tab always has a label -- that is what makes it a tab
		 * rather than a toolbar button -- and WordPress puts no glyph on
		 * .nav-tab anywhere in its own admin. A row of icons above a row of
		 * words is the same list twice, and it is the icons that make the
		 * row look like a toolbar from some other application.
		 */
		return sprintf(
			'<button%s><span class="field-kit__panel-tab-label">%s</span>%s</button>',
			$button->render(),
			esc_html( (string) ( $panel['label'] ?? '' ) ),
			self::status( $panel['status'] ?? null )
		);
	}

	/**
	 * One panel.
	 *
	 * A switch's panels are never hidden here: the script hides all but the
	 * chosen one when it takes over, and until then -- or without it --
	 * each stands under its own heading (hidden once the segments work, as
	 * the tab names the panel then).
	 *
	 * @param string               $tab_id   The tab that names it.
	 * @param string               $panel_id The panel's id.
	 * @param array<string, mixed> $panel    Panel configuration.
	 * @param bool                 $selected Whether it is the selected panel.
	 * @param bool                 $is_switch Whether it is a switch's.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function panel( string $tab_id, string $panel_id, array $panel, bool $selected, bool $is_switch ): string {
		$region = new Attributes();
		$region->set( 'id', $panel_id );
		$region->add_class( 'field-kit__panel-body' );
		$region->set_if( $selected, 'class', 'is-selected' );
		$region->set( 'role', 'tabpanel' );
		$region->set( 'aria-labelledby', $tab_id );

		// Focusable, so moving out of the tab list has somewhere to land —
		// a panel whose first control is halfway down is otherwise reached
		// only by tabbing past everything above it.
		$region->set( 'tabindex', '0' );
		$region->set_if( ! $selected && ! $is_switch, 'hidden', true );

		$heading = $is_switch
			? sprintf(
				'<h3 class="field-kit__panel-heading">%s%s</h3>',
				esc_html( (string) ( $panel['label'] ?? '' ) ),
				self::status( $panel['status'] ?? null )
			)
			: '';

		$description = (string) ( $panel['description'] ?? '' );
		$description = '' === $description ? '' : sprintf( '<div class="field-kit__panel-description">%s</div>', wp_kses_post( $description ) );

		return sprintf( '<div%s>%s%s%s</div>', $region->render(), $heading, $description, (string) ( $panel['content'] ?? '' ) );
	}
}
