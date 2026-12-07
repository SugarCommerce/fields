<?php
/**
 * Section Splitting
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Support;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\Layout\AccordionType;
use SugarCommerce\Fields\Types\Layout\TabType;
use SugarCommerce\Fields\Utils\Runtime;

/**
 * Turns a flat list of fields into tabs or collapsible regions.
 *
 * A `tab` or `accordion` field is a marker rather than a control: it divides
 * everything after it, up to the next marker, which is ACF's model and the
 * one people expect.
 *
 * This lives apart from FieldSet because a field set is not the only thing
 * that lays fields out. A post metabox, a term form and a user profile each
 * build their own `form-table` and ask the kit for one control at a time --
 * which meant the markers reached them as ordinary fields, rendered nothing,
 * and every tabbed metabox on the demo came out as one flat list with no
 * tabs anywhere. Splitting is the part they were missing; how a group is
 * drawn is theirs, and it is passed in.
 *
 * @since 1.0.0
 */
final class Sections {

	/**
	 * Split fields on tab or accordion markers.
	 *
	 * Anything before the first marker belongs to no section and is returned
	 * as `lead`, so a set can open with a few fields and then start tabbing.
	 * A marker of the same kind marked `endpoint` closes the last section:
	 * what follows it is `tail`, drawn after the sections (ACF's endpoint),
	 * so a set can go on under its tabs with fields every tab shares.
	 *
	 * One marker is not a division, so a single tab is treated as no tabs at
	 * all -- a tab strip with one tab is furniture that does nothing.
	 *
	 * A caller that lays out more than fields -- a flyout puts its own
	 * components between them, already drawn -- passes those along as they
	 * are: anything that is not a Field is never a marker, and lands in the
	 * group it falls in for the render callback to draw.
	 *
	 * @param array<int, Field|mixed> $fields The built fields, and anything drawn between them.
	 *
	 * @return array{kind: string, lead: array, sections: array<int, array{field: Field, fields: array}>, tail: array}|array
	 *         An empty array when there is nothing to divide.
	 * @since 1.0.0
	 */
	public static function split( array $fields ): array {
		$kind     = '';
		$lead     = [];
		$sections = [];
		$tail     = [];
		$ended    = false;

		foreach ( $fields as $field ) {
			$opens = $field instanceof Field ? $field->type()->opens_section() : '';

			if ( $ended ) {
				$tail[] = $field;

				continue;
			}

			if ( '' !== $opens && self::ends( $field ) && ( '' === $kind || $opens === $kind ) ) {
				$ended = [] !== $sections;

				continue;
			}

			if ( '' !== $opens ) {
				// The first marker decides the kind. Mixing tabs and
				// accordions in one set is not a layout, it is a mistake.
				if ( '' === $kind ) {
					$kind = $opens;
				}

				if ( $opens === $kind ) {
					$sections[] = [
						'field'  => $field,
						'fields' => [],
					];

					continue;
				}
			}

			if ( [] === $sections ) {
				$lead[] = $field;

				continue;
			}

			$sections[ array_key_last( $sections ) ]['fields'][] = $field;
		}

		if ( count( $sections ) < 2 ) {
			return [];
		}

		return [
			'kind'     => $kind,
			'lead'     => $lead,
			'sections' => $sections,
			'tail'     => $tail,
		];
	}

	/**
	 * Whether a marker closes its kind's sections (`endpoint`).
	 *
	 * @param Field $field The marker.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function ends( Field $field ): bool {
		$type = $field->type();

		return match ( true ) {
			$type instanceof TabType       => TabType::ends( $field ),
			$type instanceof AccordionType => AccordionType::ends( $field ),
			default                        => false,
		};
	}

	/**
	 * Whether a field is a marker rather than a control.
	 *
	 * A caller laying fields out itself has to skip these in its flat path:
	 * they draw nothing, so left in they emit an empty row.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is_marker( Field $field ): bool {
		return '' !== $field->type()->opens_section();
	}

	/**
	 * Draw the sections, as tabs or as collapsible regions.
	 *
	 * Tabs are handed to PanelTabs, which already emits the ARIA tabs pattern
	 * its script drives -- roving tabindex, arrow keys, the lot. Accordions
	 * use details/summary, a disclosure widget the browser implements itself,
	 * including keyboard operation and find-in-page opening the right one,
	 * neither of which a div and a click handler gets.
	 *
	 * @param array    $layout The result of split().
	 * @param callable $render Given Field[], returns the markup for a group.
	 * @param string   $scope  Something unique to this set, for ids.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function render( array $layout, callable $render, string $scope ): string {
		// Anything before the first marker, drawn ahead of the sections.
		$markup = (string) $render( $layout['lead'] );

		if ( 'accordion' === $layout['kind'] ) {
			// Core's own accordion: the markup the privacy guide and Site
			// Health draw, with the classes edit.css styles on every admin
			// screen -- a heading holding a button that says whether it is
			// expanded, and a panel the button controls. A <details> element
			// did the folding for free but looked like nothing else in the
			// admin; this looks like the screen beside it, chevron at the
			// end and turning as it opens.
			//
			// The panel is the one part that does not take core's class.
			// edit.css styles the privacy guide's suggested text through it
			// -- every child that is not a heading or a div gets padding and
			// a left rule -- and a form's labels, inputs and descriptions
			// are exactly those children. The panel is ours, painted to
			// match, and nothing inside it inherits a quotation.
			$markup .= '<div class="privacy-settings-accordion field-kit__accordion"' . Runtime::stamp() . '>';

			foreach ( $layout['sections'] as $index => $section ) {
				$open  = AccordionType::starts_open( $section['field'], $index );
				$panel = sanitize_key( $scope . '-accordion-' . $index );

				$markup .= sprintf(
					'<h4 class="privacy-settings-accordion-heading">' .
					'<button aria-expanded="%1$s" class="privacy-settings-accordion-trigger" aria-controls="%2$s" type="button">' .
					'<span class="title">%3$s</span><span class="icon"></span></button></h4>' .
					'<div id="%2$s" class="field-kit__accordion-panel"%4$s>%5$s</div>',
					$open ? 'true' : 'false',
					esc_attr( $panel ),
					esc_html( $section['field']->label() ),
					$open ? '' : ' hidden',
					$render( $section['fields'] )
				);
			}

			return $markup . '</div>' . self::tail( $layout, $render );
		}

		// The first marker says how the strip looks; any marker can say it
		// is the one open first.
		$panels   = [];
		$selected = '';
		$first    = $layout['sections'][0]['field'];

		foreach ( $layout['sections'] as $index => $section ) {
			$field = $section['field'];
			$slug  = 'section-' . $index;

			if ( '' === $selected && TabType::selected( $field ) ) {
				$selected = $slug;
			}

			$panels[ $slug ] = [
				'label'       => $field->label(),
				'status'      => TabType::status( $field ),
				'description' => $field->description(),
				'content'     => $render( $section['fields'] ),
			];
		}

		$markup .= PanelTabs::render(
			self::scope_id( $scope, count( $layout['sections'] ) ),
			$panels,
			[
				'appearance' => TabType::appearance( $first ),
				'selected'   => $selected,
			]
		);

		return $markup . self::tail( $layout, $render );
	}

	/**
	 * What follows an endpoint, drawn after the sections.
	 *
	 * @param array    $layout The result of split().
	 * @param callable $render Given Field[], returns the markup for a group.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function tail( array $layout, callable $render ): string {
		$tail = (array) ( $layout['tail'] ?? [] );

		return [] === $tail ? '' : (string) $render( $tail );
	}

	/**
	 * An id prefix unique to one set of sections on the page.
	 *
	 * Two metaboxes each with tabs would otherwise both call their first
	 * panel `section-0`, and a duplicate id breaks aria-controls: the second
	 * tab strip drives the first one's panels.
	 *
	 * @param string $scope Something unique to the set.
	 * @param int    $count How many sections it has.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function scope_id( string $scope, int $count ): string {
		return Runtime::handle( 'section' ) . '-' . substr( md5( $scope . $count ), 0, 8 );
	}
}
