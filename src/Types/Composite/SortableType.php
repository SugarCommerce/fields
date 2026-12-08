<?php
/**
 * Sortable Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Composite;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * A list the user puts in order.
 *
 * Ordering and choosing are separate jobs, and only the first is always
 * wanted. A checkbox beside every row invites the reader to work out what
 * unticking one would do, and in a list that is only ever reordered the
 * answer is nothing. `selectable` turns the choosing half on for the fields
 * that want both.
 *
 * Each row is a list item in an ordered list, so its position is structural
 * rather than only visual. Reordering is by drag handle, with move buttons
 * that are hidden until focused — a drag cannot be performed from a keyboard,
 * so those buttons are the only way to reorder without a pointer.
 *
 * A `row` callback makes each row the caller's: a body (and something
 * after the switch) of its own markup, a handle that is dragged -- the row
 * lifted and following the pointer, a finger's too, while a gap marks
 * where it lands -- or moved with the arrow keys, each move said aloud,
 * and with `selectable` a switch (`appearance` `switch`) of which `min`
 * stay on. `lead` marks the first row on, preferring a row that says
 * `prefer`; `keep_order` keeps the place of the rows switched off too.
 *
 *     'type'       => 'sortable',
 *     'options'    => [ 'stripe' => 'Stripe', 'paypal' => 'PayPal' ],
 *     'selectable' => true,
 *     'appearance' => 'switch',
 *     'min'        => 1,
 *     'keep_order' => true,
 *     'lead'       => true,
 *     'row'        => fn( string $key, string $label, bool $on ): array => [
 *         'body'   => '<strong>' . esc_html( $label ) . '</strong><span data-sortable-lead hidden>Default</span>',
 *         'after'  => '<a class="button" href="#">Manage</a>',
 *         'prefer' => is_ready( $key ),
 *     ],
 *
 * @since 1.0.0
 */
final class SortableType extends AbstractType {

	/**
	 * Render the ordered list.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		if ( is_callable( $field->get( 'row' ) ) ) {
			return $this->render_rows( $field, $attributes );
		}

		$options    = $field->options();
		$order      = $this->ordered_keys( $field, $options );
		$total      = count( $order );
		$name       = (string) $attributes->get( 'name' );
		$active     = array_map( 'strval', (array) $field->value() );
		$selectable = (bool) $field->get( 'selectable', false );
		$markup     = '';

		foreach ( $order as $position => $key ) {
			$label    = (string) ( $options[ $key ] ?? $key );
			$included = ! $selectable || [] === $active || in_array( (string) $key, $active, true );

			$markup .= sprintf(
				'<li class="field-kit__sortable-item" data-key="%1$s">%2$s' .
				'<span class="field-kit__sortable-actions">%3$s%4$s' .
				'<span class="field-kit__drag-handle" aria-hidden="true">%5$s</span>' .
				'</span></li>',
				esc_attr( (string) $key ),
				$this->render_control( $name, (string) $key, $label, $included, $selectable ),
				$this->move_button( $label, 'up', $position < 1 ),
				$this->move_button( $label, 'down', $position >= $total - 1 ),
				Glyphs::get( 'drag' )
			);
		}

		return sprintf( '<ol class="field-kit__sortable">%s</ol>', $markup );
	}

	/**
	 * Render the caller's rows: a handle, the row's own markup, a switch.
	 *
	 * The order is the order the rows are posted in -- each carries its key
	 * in a hidden `{name}[order][]` with `keep_order`, or its switch or a
	 * hidden input as `{name}[]` -- so moving a row is all a reorder does.
	 * A list of one has no handle.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_rows( Field $field, Attributes $attributes ): string {
		$options    = $field->options();
		$order      = $this->ordered_keys( $field, $options );
		$name       = (string) $attributes->get( 'name' );
		$id         = (string) ( $attributes->get( 'id' ) ?: $field->input_id() );
		$selectable = (bool) $field->get( 'selectable', false );
		$keep       = (bool) $field->get( 'keep_order', false );
		$switch     = 'switch' === $field->get( 'appearance' );
		$on         = $this->switched_on( $field, $order );
		$labels     = $this->labels( $field );
		$many       = count( $order ) > 1;
		$help       = $id . '-help';
		$row        = $field->get( 'row' );
		$markup     = '';

		foreach ( $order as $key ) {
			$label = (string) ( $options[ $key ] ?? $key );
			$is_on = ! $selectable || in_array( $key, $on, true );
			$given = $row( $key, $label, $is_on );
			$given = is_array( $given ) ? $given : [ 'body' => (string) $given ];
			$value = sprintf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $keep ? $name . '[order][]' : $name . '[]' ), esc_attr( $key ) );

			if ( $selectable ) {
				$value = ( $keep ? $value : '' ) . sprintf(
					'<div class="field-kit__sortable-on"><label class="field-kit__sortable-switch"><input type="checkbox" class="field-kit__checkbox%1$s" name="%2$s" value="%3$s"%4$s><span class="field-kit__sortable-switch-text">%5$s</span><span class="screen-reader-text">%6$s</span></label></div>',
					$switch ? ' field-kit__toggle' : '',
					esc_attr( $keep ? $name . '[on][]' : $name . '[]' ),
					esc_attr( $key ),
					$is_on ? ' checked' : '',
					esc_html( $labels['switch'] ),
					esc_html( sprintf( $labels['switch_for'], $label ) )
				);
			}

			$markup .= sprintf(
				'<li class="field-kit__sortable-item field-kit__sortable-row%1$s" data-key="%2$s" data-label="%3$s"%4$s>%5$s%6$s<div class="field-kit__sortable-body">%7$s</div>%8$s%9$s</li>',
				$is_on ? '' : ' is-off',
				esc_attr( $key ),
				esc_attr( $label ),
				! empty( $given['prefer'] ) ? ' data-prefer="1"' : '',
				$selectable ? '' : $value,
				$many ? sprintf(
					'<button type="button" class="field-kit__drag-handle" aria-describedby="%1$s" aria-label="%2$s">%3$s</button>',
					esc_attr( $help ),
					esc_attr( sprintf( $labels['handle'], $label ) ),
					Glyphs::get( 'drag' )
				) : '',
				(string) ( $given['body'] ?? '' ),
				$selectable ? $value : '',
				'' !== (string) ( $given['after'] ?? '' ) ? '<div class="field-kit__sortable-after">' . $given['after'] . '</div>' : ''
			);
		}

		$wrapper = new Attributes();
		$wrapper->add_class( 'field-kit__sortable-rows' );
		$wrapper->set_if( $many, 'data-handles', 'true' );

		if ( $attributes->has( 'class' ) ) {
			$wrapper->add_class( ...preg_split( '/\s+/', trim( (string) $attributes->get( 'class' ) ) ) );
		}

		$list = new Attributes();
		$list->add_class( 'field-kit__sortable', 'field-kit__sortable--rows' );
		$list->set( 'data-drag', 'lift' );
		$list->set( 'data-moved', $labels['moved'] );
		$list->set( 'data-first', $labels['first'] );
		$list->set( 'data-last', $labels['last'] );
		$list->set_if( $selectable && (int) $field->get( 'min', 0 ) > 0, 'data-min', (string) (int) $field->get( 'min', 0 ) );
		$list->set_if( $selectable, 'data-min-message', $labels['min'] );
		$list->set_if( (bool) $field->get( 'lead', false ), 'data-lead', 'true' );

		return sprintf(
			'<div%1$s>%2$s%3$s<ol%4$s>%5$s</ol>%6$s<p class="screen-reader-text field-kit__sortable-status" aria-live="assertive"></p></div>',
			$wrapper->render(),
			// With every switch off a form sends no `on`; this says it was sent.
			$selectable && $keep ? sprintf( '<input type="hidden" name="%s" value="">', esc_attr( $name . '[on][]' ) ) : '',
			(string) $field->get( 'head', '' ),
			$list->render(),
			$markup,
			$many ? sprintf( '<p class="screen-reader-text" id="%1$s">%2$s</p>', esc_attr( $help ), esc_html( $labels['help'] ) ) : ''
		);
	}

	/**
	 * The keys switched on: `on` as stored, or every key but those `off`,
	 * or all of them when nothing was said.
	 *
	 * @param Field    $field The field.
	 * @param string[] $order The keys, in order.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private function switched_on( Field $field, array $order ): array {
		$value = $field->value();

		if ( ! is_array( $value ) || [] === $value ) {
			return $order;
		}

		if ( $field->get( 'keep_order', false ) ) {
			if ( isset( $value['on'] ) ) {
				return array_values( array_intersect( $order, array_map( 'strval', (array) $value['on'] ) ) );
			}

			return array_values( array_diff( $order, array_map( 'strval', (array) ( $value['off'] ?? [] ) ) ) );
		}

		return array_values( array_intersect( $order, array_map( 'strval', $value ) ) );
	}

	/**
	 * The rows' words, the caller's over these.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private function labels( Field $field ): array {
		return array_merge(
			[
				/* translators: %s: a row's name. */
				'handle'     => __( 'Move %s', 'sugarcommerce' ),
				'help'       => __( 'Press the up or down arrow key to move it.', 'sugarcommerce' ),
				/* translators: 1: a row's name, 2: its place, 3: how many there are. */
				'moved'      => __( '%1$s moved to %2$s of %3$s.', 'sugarcommerce' ),
				/* translators: %s: a row's name. */
				'first'      => __( '%s is already first.', 'sugarcommerce' ),
				/* translators: %s: a row's name. */
				'last'       => __( '%s is already last.', 'sugarcommerce' ),
				'switch'     => __( 'On', 'sugarcommerce' ),
				/* translators: %s: a row's name. */
				'switch_for' => __( 'Use %s', 'sugarcommerce' ),
				'min'        => __( 'At least one stays on.', 'sugarcommerce' ),
			],
			array_map( 'strval', array_filter( (array) $field->get( 'labels', [] ), 'is_scalar' ) )
		);
	}

	/**
	 * Render one row's value and label.
	 *
	 * @param string $name       The input name.
	 * @param string $key        The option key.
	 * @param string $label      The option label.
	 * @param bool   $included   Whether the item is selected.
	 * @param bool   $selectable Whether items can be excluded.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_control( string $name, string $key, string $label, bool $included, bool $selectable ): string {
		if ( ! $selectable ) {
			// Order alone: the value rides in a hidden input, since the
			// order of the posted values is the whole answer.
			return sprintf(
				'<input type="hidden" name="%s" value="%s" /><span class="field-kit__sortable-label">%s</span>',
				esc_attr( $name . '[]' ),
				esc_attr( $key ),
				esc_html( $label )
			);
		}

		$box = new Attributes();
		$box->set( 'type', 'checkbox' );
		$box->set( 'name', $name . '[]' );
		$box->set( 'value', $key );
		$box->set_if( $included, 'checked', true );

		return sprintf(
			'<label class="field-kit__sortable-label"><input%s /> <span>%s</span></label>',
			$box->render(),
			esc_html( $label )
		);
	}

	/**
	 * A reorder button.
	 *
	 * @param string $label     The item's label, for the accessible name.
	 * @param string $direction Either "up" or "down".
	 * @param bool   $disabled  Whether the move is possible.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function move_button( string $label, string $direction, bool $disabled ): string {
		$button = new Attributes();
		$button->set( 'type', 'button' );
		$button->add_class( 'button-link', 'field-kit__sortable-move' );
		$button->set( 'data-direction', $direction );
		$button->set_if( $disabled, 'disabled', true );
		$button->set(
			'aria-label',
			'up' === $direction
				/* translators: %s: option label */
				? sprintf( __( 'Move %s earlier', 'sugarcommerce' ), $label )
				/* translators: %s: option label */
				: sprintf( __( 'Move %s later', 'sugarcommerce' ), $label )
		);

		return sprintf(
			'<button%s>%s</button>',
			$button->render(),
			Glyphs::get( 'up' === $direction ? 'up' : 'down' )
		);
	}

	/**
	 * The option keys in their stored order, with any new options appended.
	 *
	 * An option added to the config after a value was stored must still
	 * appear, or it becomes invisible and unreachable.
	 *
	 * @param Field                 $field   The field.
	 * @param array<string, string> $options Configured options.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private function ordered_keys( Field $field, array $options ): array {
		$stored = (array) $field->value();
		$stored = array_map( 'strval', $field->get( 'keep_order', false ) ? (array) ( $stored['order'] ?? [] ) : array_filter( $stored, 'is_scalar' ) );
		$keys   = array_map( 'strval', array_keys( $options ) );
		$order  = array_values( array_intersect( $stored, $keys ) );

		return array_merge( $order, array_values( array_diff( $keys, $order ) ) );
	}

	/**
	 * Coerce a submitted value: the keys in order, or with `keep_order`
	 * every key in order and those switched `on` -- at least `min` of them,
	 * the first rows' when too few were.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return array<int|string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): array {
		$allowed = array_map( 'strval', array_keys( $field->options() ) );
		$keys    = static fn( $given ): array => array_values( array_unique( array_intersect( array_map( 'strval', array_filter( (array) $given, 'is_scalar' ) ), $allowed ) ) );

		if ( ! $field->get( 'keep_order', false ) ) {
			return $keys( $value );
		}

		$value = is_array( $value ) ? $value : [];
		$order = $keys( $value['order'] ?? [] );
		$order = array_merge( $order, array_values( array_diff( $allowed, $order ) ) );
		$on    = array_values( array_intersect( $order, $keys( $value['on'] ?? [] ) ) );

		foreach ( array_diff( $order, $on ) as $key ) {
			if ( count( $on ) >= (int) $field->get( 'min', 0 ) ) {
				break;
			}

			$on[] = $key;
		}

		return [
			'order' => $order,
			'on'    => array_values( array_intersect( $order, $on ) ),
		];
	}

	/**
	 * Needs a fieldset and legend.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function is_grouped(): bool {
		return true;
	}

	/**
	 * The chosen keys, in the order they were arranged.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		if ( $field->get( 'keep_order', false ) ) {
			return [
				'type'       => 'object',
				'properties' => [
					'order' => [
						'type'  => 'array',
						'items' => [ 'type' => 'string' ],
					],
					'on'    => [
						'type'  => 'array',
						'items' => [ 'type' => 'string' ],
					],
				],
			];
		}

		return [
			'type'  => 'array',
			'items' => [ 'type' => 'string' ],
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
			[ 'selectable', 'row', 'appearance', 'min', 'keep_order', 'lead', 'labels', 'head' ]
		);
	}
}
