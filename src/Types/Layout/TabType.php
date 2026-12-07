<?php
/**
 * Tab Field Type
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.1.0
 * @author      David Sherlock
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Layout;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\AbstractLayoutType;

/**
 * Divides the fields that follow it into a tab, up to the next tab.
 *
 * It is a marker, not a control. It renders nothing here: the field set sees
 * the marker and builds the tab list and panels around the fields between
 * markers, because that grouping cannot be expressed by a field that only
 * knows about itself.
 *
 * A form with one tab is not a form with tabs, so a single marker is ignored
 * and its fields render as they always did.
 *
 * What a marker can say (Sections, PanelTabs): `appearance` on the first,
 * `rail` (tabs down the side, the default) or `switch` (segments across the
 * top, every panel shown without the script); `selected`, a bool or a
 * closure, on the one open first; `status`, a word or `label` and `tone` (or
 * a closure returning either), beside its label; `description`, a line atop
 * its panel; and `endpoint`, on a marker of its own, which closes the tabs
 * so what follows is drawn under them.
 *
 * @since 1.0.0
 */
final class TabType extends AbstractLayoutType {

	/**
	 * This field opens a tab.
	 *
	 * @return string
	 * @since 1.1.0
	 */
	#[\Override]
	public function opens_section(): string {
		return 'tab';
	}

	/**
	 * Nothing: the field set draws the tab from the marker.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Control attributes.
	 *
	 * @return string
	 * @since 1.1.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		return '';
	}

	/**
	 * How the strip looks, said on the first marker: `rail` or `switch`.
	 *
	 * @param Field $field The first marker.
	 *
	 * @return string
	 * @since 1.1.0
	 */
	public static function appearance( Field $field ): string {
		return 'switch' === $field->get( 'appearance' ) ? 'switch' : 'rail';
	}

	/**
	 * Whether a marker's tab is the one open first.
	 *
	 * @param Field $field The marker.
	 *
	 * @return bool
	 * @since 1.1.0
	 */
	public static function selected( Field $field ): bool {
		$selected = $field->get( 'selected', false );

		return (bool) ( $selected instanceof \Closure ? $selected() : $selected );
	}

	/**
	 * The state beside a marker's label, as PanelTabs::status() takes it.
	 *
	 * @param Field $field The marker.
	 *
	 * @return mixed
	 * @since 1.1.0
	 */
	public static function status( Field $field ): mixed {
		return $field->get( 'status' );
	}

	/**
	 * Whether a marker closes the tabs rather than opening one.
	 *
	 * @param Field $field The marker.
	 *
	 * @return bool
	 * @since 1.1.0
	 */
	public static function ends( Field $field ): bool {
		return (bool) $field->get( 'endpoint', false );
	}

	/**
	 * What a marker can say.
	 *
	 * @return string[]
	 * @since 1.1.0
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge( parent::config_keys(), [ 'appearance', 'selected', 'status', 'endpoint' ] );
	}
}
