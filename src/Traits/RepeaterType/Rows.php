<?php
/**
 * Repeater Field Type: Rows
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Traits\RepeaterType;

use SugarCommerce\Fields\Conditions;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\Support\PanelTabs;
use SugarCommerce\Fields\Utils\Runtime;

/**
 * A repeater's rows: plain, or collapsible with a title drawn from what they hold.
 *
 * Part of RepeaterType: only the class uses it.
 *
 * @since 1.0.0
 */
trait Rows {

	/**
	 * Render one row.
	 *
	 * @param Field                $field The field.
	 * @param int                  $index Row index.
	 * @param array<string, mixed> $row   Row values.
	 * @param int                  $total Total rows.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_row( Field $field, int $index, array $row, int $total ): string {
		$position = sprintf(
			/* translators: 1: row number, 2: total rows */
			__( 'Row %1$d of %2$d', 'sugarcommerce' ),
			$index + 1,
			$total
		);

		if ( $this->is_table( $field ) ) {
			return $this->render_table_row( $field, $index, $row, $position );
		}

		// A row's switch, drawn in its heading rather than with the rest.
		$children = $this->with_placeholders( $field, $field->sub_fields(), $row );
		$switch   = $this->is_collapsible( $field ) ? (string) $field->get( 'row_switch', '' ) : '';
		$toggle   = '';

		if ( '' !== $switch && isset( $children[ $switch ] ) ) {
			$toggle = $this->render_children(
				$field,
				$row,
				$field->input_name() . '[' . $index . ']',
				'row' . $index,
				[ $switch => $children[ $switch ] ],
				false
			);

			unset( $children[ $switch ] );
		}

		// Scoped by row: without it every row reuses the same child ids and
		// each label after the first points at the wrong control.
		$fields = $this->render_row_fields( $field, $index, $row, $children );

		// A row the plugin keeps has nothing to remove it with -- and an
		// empty space the bin's size in its place, so every row's
		// switch, handle and chevron stand in one column.
		$lock    = (string) $field->get( 'row_lock', '' );
		$locked  = '' !== $lock && ! empty( $row[ $lock ] );
		$actions = $this->row_handle( $index, $total )
			. ( $locked ? '<span class="field-kit__repeater-remove-space" aria-hidden="true"></span>' : $this->row_button( 'remove', $position, __( 'Remove', 'sugarcommerce' ), 'trash', false ) );

		if ( $this->is_collapsible( $field ) ) {
			$toggle = $this->row_link( $field, $index, $row ) . ( '' !== $toggle ? '<span class="field-kit__repeater-switch">' . $toggle . '</span>' : '' );

			return $this->render_collapsible_row( $field, $index, $row, $position, $fields, $actions, $toggle );
		}

		return sprintf(
			'<li class="field-kit__repeater-row" data-index="%d"%s>' .
			'<span class="field-kit__repeater-position screen-reader-text">%s</span>' .
			'<div class="field-kit__repeater-fields">%s</div>' .
			'<div class="field-kit__repeater-actions">%s</div></li>',
			$index,
			$this->remove_confirm( $field, $index, $row ),
			esc_html( $position ),
			$fields,
			$actions
		);
	}

	/**
	 * A card row's fields, with `tab` markers among them drawn as a switch.
	 *
	 * The fields before the first marker are drawn above it, then segments
	 * across the row -- one set of the row's fields shown at a time -- and
	 * what follows an `endpoint` is drawn under them, as in a field set
	 * (Sections). Always segments: a rail down the side of a card leaves
	 * its fields no room. One marker is no set of tabs, and is ignored.
	 * Each set, and the fields around them, may hold folds of its own.
	 *
	 * @param Field                               $field    The repeater.
	 * @param int                                 $index    Row index.
	 * @param array<string, mixed>                $row      Row values.
	 * @param array<string, array<string, mixed>> $children Its fields.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_row_fields( Field $field, int $index, array $row, array $children ): string {
		$groups   = $this->split_on( 'tab', $children );
		$tabs     = array_filter( $groups, static fn( array $group ): bool => null !== $group['marker'] );
		$is_tabs  = count( $tabs ) > 1;
		$above    = '';
		$under    = '';
		$panels   = [];
		$selected = '';

		foreach ( $groups as $group ) {
			$inside = $this->render_folds( $field, $index, $row, $group['fields'] );

			if ( ! $is_tabs || null === $group['marker'] ) {
				$above .= [] === $panels ? $inside : '';
				$under .= [] === $panels ? '' : $inside;

				continue;
			}

			[ $key, $marker ] = $group['marker'];

			$selected       = ! empty( $marker['selected'] ) ? $key : $selected;
			$panels[ $key ] = [
				'label'       => (string) ( $marker['label'] ?? '' ),
				'description' => (string) ( $marker['description'] ?? '' ),
				'content'     => $inside,
			];
		}

		$switch = PanelTabs::render(
			sanitize_key( $field->input_id() . '_row' . $index ),
			$panels,
			[
				'appearance' => 'switch',
				'selected'   => $selected,
			]
		);

		return $above . $switch . $under;
	}

	/**
	 * Some of a card row's fields, with any folded behind an `accordion` marker.
	 *
	 * A marker among a row's fields opens a fold holding every field after
	 * it, up to the next marker; one with `endpoint` closes the fold, and
	 * what follows is drawn under it. Unlike a field set's accordion, one
	 * marker is enough: a row's fold is a disclosure -- the optional fields
	 * most rows never need -- not a layout. It starts closed, unless it is
	 * marked `open` or something in it is filled in (holds_any()): what
	 * was saved is never hidden. Core's accordion markup, as Sections draws
	 * it, so the one script opens both, a row added on the page included.
	 * Its marker's key is on it as a field's is (`data-field-key`), so
	 * whatever shows and hides a row's fields can do the same to a fold.
	 *
	 * Two more things a marker may say:
	 *
	 * - `summary` -- what is in the fold, written after its heading as the
	 *   fields in it change: templates, as a closed row's are (summary()),
	 *   with `none` the words for nothing. A fold that says what it holds
	 *   hides nothing by being closed, so it starts closed.
	 * - `switch` -- the key of a toggle in the fold, drawn on its heading:
	 *   the rest of the fold can be opened while the toggle is on, and
	 *   turning it on opens it.
	 *
	 * And `show_when`, as a field's: the fold and everything in it are there
	 * only while it holds.
	 *
	 * @param Field                               $field    The repeater.
	 * @param int                                 $index    Row index.
	 * @param array<string, mixed>                $row      Row values.
	 * @param array<string, array<string, mixed>> $children Its fields.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_folds( Field $field, int $index, array $row, array $children ): string {
		$prefix = $field->input_name() . '[' . $index . ']';
		$scope  = 'row' . $index;
		$labels = $this->labels_rows( $field );
		$markup = '';

		foreach ( $this->split_on( 'accordion', $children ) as $group ) {
			$inside = $this->render_children( $field, $row, $prefix, $scope, $group['fields'], $labels );

			if ( null === $group['marker'] ) {
				$markup .= $inside;

				continue;
			}

			[ $key, $marker ] = $group['marker'];

			$panel  = sanitize_key( $field->input_id() . '_' . $scope . '_' . $key );
			$name   = (string) ( $marker['switch'] ?? '' );
			$switch = array_intersect_key( $group['fields'], [ $name => true ] );
			$on     = [] === $switch || $this->holds_any( $row, $switch );
			$says   = $this->summary_parts( $marker['summary'] ?? [] );
			$open   = $on && ( ! empty( $marker['open'] ) || ( [] === $says && $this->holds_any( $row, $group['fields'] ) ) );
			$toggle = '';
			$shown  = Conditions::from( $marker['show_when'] ?? [] );

			// Beside the button that opens the fold, not in it: each is
			// worked, and read out, on its own.
			if ( [] !== $switch ) {
				$inside = $this->render_children( $field, $row, $prefix, $scope, array_diff_key( $group['fields'], $switch ), $labels );
				$toggle = '<div class="field-kit__repeater-fold-switch">' . $this->render_children( $field, $row, $prefix, $scope, $switch ) . '</div>';
			}

			$markup .= sprintf(
				'<div class="privacy-settings-accordion field-kit__accordion field-kit__repeater-fold%9$s" data-field-key="%7$s"%12$s%1$s>' .
				'<h4 class="privacy-settings-accordion-heading">' .
				'<button aria-expanded="%2$s" class="privacy-settings-accordion-trigger" aria-controls="%3$s" type="button"%10$s>' .
				'<span class="title">%4$s</span>%8$s<span class="icon"></span></button></h4>%11$s' .
				'<div id="%3$s" class="field-kit__accordion-panel field-kit__repeater-fold-panel"%5$s>%6$s</div></div>',
				Runtime::stamp(),
				$open ? 'true' : 'false',
				esc_attr( $panel ),
				esc_html( (string) ( $marker['label'] ?? '' ) ),
				$open ? '' : ' hidden',
				$inside,
				esc_attr( (string) $key ),
				[] === $says ? '' : sprintf(
					'<span class="field-kit__repeater-fold-summary" data-summary="%s" data-none="%s"></span>',
					esc_attr( (string) wp_json_encode( $says ) ),
					esc_attr( (string) ( $marker['none'] ?? '' ) )
				),
				[] === $switch ? '' : ' field-kit__repeater-fold--switch',
				$on ? '' : ' disabled',
				$toggle,
				$shown->is_empty() ? '' : sprintf( ' data-conditions="%s"', esc_attr( (string) wp_json_encode( $shown->to_array() ) ) )
			);
		}

		return $markup;
	}

	/**
	 * A row's fields split on one kind of marker: the fields before the
	 * first, then a group for each marker, then what follows an endpoint.
	 * A marker with nothing after it is no group.
	 *
	 * @param string                              $kind     `tab` or `accordion`.
	 * @param array<string, array<string, mixed>> $children The row's fields.
	 *
	 * @return array<int, array{marker: array{0: string, 1: array<string, mixed>}|null, fields: array<string, array<string, mixed>>}>
	 * @since 1.0.0
	 */
	private function split_on( string $kind, array $children ): array {
		$groups = [
			[
				'marker' => null,
				'fields' => [],
			],
		];

		foreach ( $children as $key => $config ) {
			if ( $kind !== ( $config['type'] ?? '' ) ) {
				$groups[ array_key_last( $groups ) ]['fields'][ $key ] = $config;

				continue;
			}

			$groups[] = [
				'marker' => ! empty( $config['endpoint'] ) ? null : [ (string) $key, (array) $config ],
				'fields' => [],
			];
		}

		return array_values(
			array_filter(
				$groups,
				static fn( array $group ): bool => [] !== $group['fields']
			)
		);
	}

	/**
	 * Whether a row has something in any of some fields: what opens the
	 * fold they are in.
	 *
	 * Something a person would look for there. A switch that is off, a
	 * value still at its default and a field its own `show_when` hides in
	 * this row are nothing to open it for.
	 *
	 * @param array<string, mixed>                $row    Row values.
	 * @param array<string, array<string, mixed>> $fields The fields, by key.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private function holds_any( array $row, array $fields ): bool {
		foreach ( $fields as $key => $child ) {
			$value = $row[ $key ] ?? null;

			if ( is_array( $value ) ? [] === array_filter( $value ) : '' === trim( (string) $value ) ) {
				continue;
			}

			if ( is_scalar( $value ) && is_scalar( $child['default'] ?? null ) && (string) $value === (string) $child['default'] ) {
				continue;
			}

			if ( in_array( $child['type'] ?? '', [ 'toggle', 'checkbox' ], true ) && ! in_array( $value, [ 1, '1', true, 'yes', 'on' ], true ) ) {
				continue;
			}

			$shown = Conditions::from( $child['show_when'] ?? [] );

			// One that turns on a field outside the row cannot be told here.
			if ( [] !== array_diff( $shown->fields(), array_keys( $row ) ) || $shown->are_met( $row ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * What a saved row has behind it, said before it is removed: the
	 * field's `remove_confirm`, as the row's `data-remove-confirm`.
	 *
	 * Nothing for the template, or a row with nothing in it: a row added
	 * on this screen has nothing behind it but itself.
	 *
	 * @param Field                $field The repeater.
	 * @param int                  $index Zero-based row index.
	 * @param array<string, mixed> $row   The row's values.
	 *
	 * @return string The attribute, with a space before it; '' for none.
	 * @since 1.0.0
	 */
	private function remove_confirm( Field $field, int $index, array $row ): string {
		$callback = $field->get( 'remove_confirm' );

		if ( $index < 0 || ! is_callable( $callback ) || ! $this->has_content( $row ) ) {
			return '';
		}

		$said = trim( (string) $callback( $row, $field ) );

		return '' !== $said ? ' data-remove-confirm="' . esc_attr( $said ) . '"' : '';
	}

	/**
	 * Where a saved row leads, in its heading: the field's `row_link`.
	 *
	 * Nothing for the template, or a row it gives no address for. It opens
	 * beside the form, which may hold changes nobody has saved.
	 *
	 * @param Field                $field The repeater.
	 * @param int                  $index Zero-based row index.
	 * @param array<string, mixed> $row   The row's values.
	 *
	 * @return string Markup.
	 * @since 1.0.0
	 */
	private function row_link( Field $field, int $index, array $row ): string {
		$callback = $field->get( 'row_link' );
		$link     = $index >= 0 && is_callable( $callback ) && $this->has_content( $row ) ? (array) $callback( $row, $field ) : [];
		$url      = esc_url( (string) ( $link['url'] ?? '' ) );

		if ( '' === $url ) {
			return '';
		}

		return sprintf(
			'<a class="field-kit__repeater-link" href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			$url,
			esc_html( (string) ( $link['label'] ?? __( 'Open', 'sugarcommerce' ) ) ),
			esc_html__( '(opens in a new tab)', 'sugarcommerce' )
		);
	}

	/**
	 * A row that can be folded away, titled by one of its own fields.
	 *
	 * Three price tiers, each with a licence and its own files, is three
	 * screens of form to scroll past to reach the third. Collapsed, the same
	 * three are a list you can see at once -- which is also the only view
	 * that makes reordering them mean anything.
	 *
	 * The header is a button so the whole strip is the target rather than a
	 * chevron at the end of it, and the title doubles as the row's accessible
	 * name: `aria-describedby` on a "Show or hide" button is what tells a
	 * screen reader which row is being shown or hidden.
	 *
	 * @param Field                $field    The repeater.
	 * @param int                  $index    Zero-based row index.
	 * @param array<string, mixed> $row      The row's values.
	 * @param string               $position Human row position.
	 * @param string               $fields   The rendered children.
	 * @param string               $actions  The rendered row controls.
	 * @param string               $toggle   The row's link and switch, for its heading.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_collapsible_row(
		Field $field,
		int $index,
		array $row,
		string $position,
		string $fields,
		string $actions,
		string $toggle = ''
	): string {
		$closed   = $this->starts_closed( $field, $row );
		$title_id = $field->input_id() . '_row' . $index . '_title';
		$title    = sprintf(
			'<span class="field-kit__repeater-title" id="%1$s" data-fallback="%2$s">%3$s</span>',
			esc_attr( $title_id ),
			esc_attr( $this->position_title( $field, $index ) ),
			esc_html( $this->row_title( $field, $row, $index ) )
		);
		$described = $title_id;

		// The row as it will look, after its name: written by the script
		// from the row's own fields, as the summary is.
		$preview = [] !== $this->summary( $field, 'preview' );

		if ( $preview ) {
			$title .= '<span class="field-kit__repeater-preview" aria-hidden="true"></span>';
		}

		// What the row holds, after its name, for a list that is read
		// closed. Written by the script from the row's own controls -- on
		// load and as they change -- so it is never a second copy of what
		// the fields say that can disagree with them.
		if ( [] !== $this->summary( $field ) ) {
			$summary_id = $field->input_id() . '_row' . $index . '_summary';
			$described .= ' ' . $summary_id;
			$title     .= sprintf( '<span class="field-kit__repeater-summary" id="%s"></span>', esc_attr( $summary_id ) );
		}

		if ( $preview || [] !== $this->summary( $field ) ) {
			$title = '<span class="field-kit__repeater-heading">' . $title . '</span>';
		}

		return sprintf(
			'<li class="field-kit__repeater-row field-kit__repeater-row--collapsible%1$s" data-index="%2$d"%12$s>' .
			'<span class="field-kit__repeater-position screen-reader-text">%3$s</span>' .
			'<div class="field-kit__repeater-header">' .
			'%7$s' .
			'%11$s' .
			'<span class="field-kit__repeater-actions">%8$s</span>' .
			'<button type="button" class="field-kit__repeater-toggle" aria-expanded="%4$s" aria-describedby="%5$s">' .
			'<span class="screen-reader-text">%6$s</span>' .
			'<span class="field-kit__repeater-indicator" aria-hidden="true">%10$s</span>' .
			'</button>' .
			'</div>' .
			'<div class="field-kit__repeater-fields">%9$s</div></li>',
			$closed ? ' is-closed' : '',
			$index,
			esc_html( $position ),
			$closed ? 'false' : 'true',
			esc_attr( $described ),
			esc_html__( 'Show or hide this row', 'sugarcommerce' ),
			$title,
			$actions,
			$fields,
			Glyphs::get( 'up' ),
			$toggle,
			$this->remove_confirm( $field, $index, $row )
		);
	}

	/**
	 * The row's fields, each named in `placeholders` given the value of
	 * the row's field it names as its placeholder: an empty "Wording" box
	 * showing the words a badge says when it is left empty.
	 *
	 * @param Field                               $field    The repeater.
	 * @param array<string, array<string, mixed>> $children Its fields.
	 * @param array<string, mixed>                $row      The row's values.
	 *
	 * @return array<string, array<string, mixed>>
	 * @since 1.0.0
	 */
	private function with_placeholders( Field $field, array $children, array $row ): array {
		$from = $field->get( 'placeholders', [] );

		foreach ( is_array( $from ) ? $from : [] as $key => $source ) {
			$value = $row[ (string) $source ] ?? null;

			if ( isset( $children[ $key ] ) && is_scalar( $value ) && '' !== trim( (string) $value ) ) {
				$children[ $key ]['placeholder'] = (string) $value;
			}
		}

		return $children;
	}

	/**
	 * Whether rows fold away.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_collapsible( Field $field ): bool {
		return (bool) $field->get( 'collapsible', false ) && ! $this->is_table( $field ) && ! $this->is_cards( $field );
	}

	/**
	 * What a closed row says after its name, as the script is to write it.
	 *
	 * `summary` is a list of parts, joined with a middle dot. A part is a
	 * template -- "{amount} / {interval|lower}" -- or `text` and `when`:
	 * `text` one template or several, the first whose every `{key}` the row
	 * has a value for, and `when` a condition in show_when's shape. A key is
	 * a sub-field, read as it is shown: a choice by its label, an amount
	 * with its symbol; `|lower` lower-cases it and `|count` says how many are
	 * chosen in a list, how many rows a list of rows has, or how many lines
	 * a textarea does. Empty and zero are nothing, so a part about a trial of
	 * zero days is left out rather than said.
	 *
	 * Templates, not a callback: the header follows the row's controls as
	 * they are changed, which a PHP callback could only do by asking the
	 * server on every keystroke. Read only for a collapsible row, the one
	 * kind with a closed state to summarise.
	 *
	 * `preview` is read the same way, for the pill after the title.
	 *
	 * @param Field  $field The field.
	 * @param string $key   `summary`, or `preview`.
	 *
	 * @return list<array{text: list<string>, when: array<int, array<string, mixed>>}>
	 * @since 1.0.0
	 */
	protected function summary( Field $field, string $key = 'summary' ): array {
		return $this->summary_parts( 'preview' === $key ? $field->get( 'preview', [] ) : $field->get( 'summary', [] ) );
	}

	/**
	 * A summary's parts as the script reads them: a closed row's, or a
	 * fold's.
	 *
	 * @param mixed $parts The parts, as configured: see summary().
	 *
	 * @return list<array{text: list<string>, when: array<int, array<string, mixed>>}>
	 * @since 1.0.0
	 */
	private function summary_parts( $parts ): array {
		if ( ! is_array( $parts ) ) {
			return [];
		}

		$summary = [];

		foreach ( $parts as $part ) {
			if ( is_string( $part ) ) {
				$part = [ 'text' => $part ];
			}

			if ( ! is_array( $part ) ) {
				continue;
			}

			$text = array_values(
				array_filter(
					array_map( 'strval', (array) ( $part['text'] ?? [] ) ),
					static fn( string $template ): bool => '' !== trim( $template )
				)
			);

			if ( [] === $text ) {
				continue;
			}

			$summary[] = [
				'text' => $text,
				'when' => Conditions::from( $part['when'] ?? [] )->to_array(),
			];
		}

		return $summary;
	}

	/**
	 * Whether a row is drawn closed.
	 *
	 * A row with nothing in it is drawn open whatever the setting says: one
	 * just added is empty, and folding it away hides the fields somebody
	 * added it to fill in.
	 *
	 * @param Field                $field The field.
	 * @param array<string, mixed> $row   The row's values.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private function starts_closed( Field $field, array $row ): bool {
		return (bool) $field->get( 'collapsed', true ) && $this->has_content( $row );
	}

	/**
	 * What a collapsed row says.
	 *
	 * The field named by `row_title` where it holds anything, since that is
	 * what the row is called -- a price tier's name, a rate's country. The
	 * position otherwise, because a list of rows all saying "Untitled" is a
	 * list you cannot tell apart, and an empty header is a strip of nothing
	 * to click.
	 *
	 * @param Field                $field The field.
	 * @param array<string, mixed> $row   The row's values.
	 * @param int                  $index Zero-based row index.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function row_title( Field $field, array $row, int $index ): string {
		$key = (string) $field->get( 'row_title', '' );

		if ( '' !== $key && isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) && '' !== (string) $row[ $key ] ) {
			return (string) $row[ $key ];
		}

		return $this->position_title( $field, $index );
	}

	/**
	 * What a row is called while it has nothing to be called by.
	 *
	 * The field's own words where it has any: `row_title_fallback`. A new
	 * price tier is a "New price" until somebody names it, which says what
	 * the row is. Its position otherwise -- "Row 3" -- because a list of
	 * rows all saying "Untitled" is a list you cannot tell apart.
	 *
	 * Clamped, because the template the script clones is rendered at index
	 * -1 and read literally that is a row titled "Row 0".
	 *
	 * @param Field $field The field.
	 * @param int   $index Zero-based row index.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function position_title( Field $field, int $index ): string {
		$fallback = trim( (string) $field->get( 'row_title_fallback', '' ) );

		if ( '' !== $fallback ) {
			return $fallback;
		}

		return sprintf(
			/* translators: %d: row number */
			__( 'Row %d', 'sugarcommerce' ),
			max( 1, $index + 1 )
		);
	}
}
