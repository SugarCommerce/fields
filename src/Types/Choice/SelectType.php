<?php
/**
 * Select Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Choice;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * A single-choice dropdown.
 *
 * `options_by` makes its list follow another field: `[ 'field' => key,
 * 'options' => [ that field's value => [ value => label ] ] ]`. The list
 * drawn is `options` (the list for the value saved); the script swaps in
 * the other field's list as it changes, keeping the choice where the new
 * list has it -- or, `creatable`, as typed (assets/js/fields/choices/options-by.js).
 *
 * `options_from` asks the server for the list instead, each time another
 * field changes -- a product's own price options: `[ 'field' => key,
 * 'ability' => 'plugin/list-prices' ]` (a read-only ability, run with the
 * value as `input[{param}]`) or `[ 'field' => key, 'path' => '/plugin/v1/prices' ]`
 * (a REST route, asked with the value as `?{param}=`). `param` is the
 * field's key unless given; `waiting` is what the empty option says while
 * that field holds nothing. The list is the server's, so a saved choice is
 * not checked against one here: the route or the caller's own validation
 * is the allow-list (assets/js/fields/choices/options-from.js).
 *
 * @since 1.0.0
 */
class SelectType extends AbstractType {

	/**
	 * Render the select.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$attributes->add_class( 'field-kit__select' );

		if ( $this->is_multiple( $field ) ) {
			$attributes->set( 'multiple', true );
			// A multiple select posts an array, so the name must say so.
			$attributes->set( 'name', $attributes->get( 'name' ) . '[]' );
		}

		if ( $this->uses_enhanced_ui( $field ) ) {
			$attributes->add_class( 'field-kit__select--enhanced' );

			$placeholder = '' !== $field->placeholder()
				? $field->placeholder()
				: $this->default_placeholder( $field );

			$attributes->set_if( '' !== $placeholder, 'data-placeholder', $placeholder );

			// A control allowed to invent values is a tag input. Same
			// combobox, one permission.
			$attributes->set_if( $this->invents( $field ), 'data-creatable', 'true' );
		}

		$by = $field->get( 'options_by' );

		if ( is_array( $by ) && '' !== (string) ( $by['field'] ?? '' ) ) {
			$attributes->set( 'data-options-by', (string) $by['field'] );
			$attributes->set( 'data-options', (string) wp_json_encode( (object) array_map( static fn( $choices ): object => (object) (array) $choices, (array) ( $by['options'] ?? [] ) ) ) );
		}

		$from = $this->options_from( $field );

		if ( null !== $from ) {
			$attributes->set( 'data-options-from', (string) wp_json_encode( $from ) );
		}

		return sprintf(
			'<select%s>%s</select>',
			$attributes->render(),
			$this->render_options( $field )
		);
	}

	/**
	 * What the script needs to ask the server for a list: the field it
	 * follows, the address, and the name the value goes under.
	 *
	 * @param Field $field The field.
	 *
	 * @return array{field: string, url: string, key: string, waiting: string}|null Null without `options_from`, or one missing its field or address.
	 * @since 1.0.0
	 */
	private function options_from( Field $field ): ?array {
		$from = $field->get( 'options_from' );

		if ( ! is_array( $from ) || '' === (string) ( $from['field'] ?? '' ) ) {
			return null;
		}

		$key     = (string) $from['field'];
		$param   = (string) ( $from['param'] ?? $key );
		$ability = trim( (string) ( $from['ability'] ?? '' ), '/' );
		$path    = (string) ( $from['path'] ?? '' );

		if ( '' !== $ability ) {
			$url   = rest_url( 'wp-abilities/v1/abilities/' . $ability . '/run' );
			$param = 'input[' . $param . ']';
		} elseif ( '' !== $path ) {
			$url = rest_url( ltrim( $path, '/' ) );
		} else {
			return null;
		}

		return [
			'field'   => $key,
			'url'     => $url,
			'key'     => $param,
			'waiting' => (string) ( $from['waiting'] ?? '' ),
		];
	}

	/**
	 * Render the option list.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function render_options( Field $field ): string {
		$selected = $this->selected_values( $field );
		$markup   = '';

		// A non-required single select needs an empty option, or the first
		// real option is silently pre-selected and cannot be unset. Unless
		// the field says there is no such thing as unset -- a status is
		// always one of its values, and "Select" in that list is a choice
		// that means nothing. `allow_empty => false` says so without the
		// asterisk that `required` would draw beside it. A list with a choice
		// of its own for nothing, such as "One-time", has that one.
		if ( ! $this->is_multiple( $field ) && ! $field->is_required() && false !== $field->get( 'allow_empty', true ) && ! array_key_exists( '', $field->options() ) ) {
			$markup .= sprintf(
				'<option value="">%s</option>',
				esc_html( $field->get( 'empty_label', $field->placeholder() ?: __( '— Select —', 'sugarcommerce' ) ) )
			);
		}

		foreach ( $field->options() as $value => $label ) {
			// An option group is a nested array of options.
			if ( is_array( $label ) ) {
				$group = '';

				foreach ( $label as $sub_value => $sub_label ) {
					$group .= $this->render_option( (string) $sub_value, (string) $sub_label, $selected );
				}

				$markup .= sprintf( '<optgroup label="%s">%s</optgroup>', esc_attr( (string) $value ), $group );
				continue;
			}

			$markup .= $this->render_option( (string) $value, (string) $label, $selected );
		}

		return $markup . $this->render_created_options( $field, $selected ) . $this->render_asked_options( $field, $selected );
	}

	/**
	 * An option for a saved choice the server's list will hold.
	 *
	 * An `options_from` list is asked for once the page is drawn, and a
	 * select whose saved value has no option shows -- and posts -- the
	 * empty one. Drawn as its own value until the list arrives with its
	 * label, it stays chosen, and is posted as it was if no list comes.
	 *
	 * @param Field    $field    The field.
	 * @param string[] $selected Currently selected values.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_asked_options( Field $field, array $selected ): string {
		if ( null === $this->options_from( $field ) || (bool) $field->get( 'creatable', false ) ) {
			return '';
		}

		$known  = array_map( 'strval', array_keys( $field->options() ) );
		$markup = '';

		foreach ( array_diff( $selected, $known ) as $value ) {
			if ( '' !== $value ) {
				$markup .= $this->render_option( $value, $value, $selected );
			}
		}

		return $markup;
	}

	/**
	 * Options for values that were invented rather than chosen.
	 *
	 * A creatable control stores whatever was typed, and the configured
	 * options will never contain it. Without this the value saved, then had
	 * no `<option>` to be selected on when the page was drawn again — so it
	 * vanished from the control, looked like it had never saved, and was
	 * genuinely lost on the next save, because a value with no option is not
	 * in the form that submits.
	 *
	 * The relational types have always done this, resolving labels for what
	 * is stored. That is why a creatable `ajax` field kept its words and a
	 * creatable `enhanced_select` did not.
	 *
	 * @param Field    $field    The field.
	 * @param string[] $selected Currently selected values.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function render_created_options( Field $field, array $selected ): string {
		if ( ! (bool) $field->get( 'creatable', false ) ) {
			return '';
		}

		$known = [];

		foreach ( $field->options() as $value => $label ) {
			if ( is_array( $label ) ) {
				$known = array_merge( $known, array_map( 'strval', array_keys( $label ) ) );

				continue;
			}

			$known[] = (string) $value;
		}

		$markup = '';

		foreach ( array_diff( $selected, $known ) as $value ) {
			// Nothing selected comes back as a single empty string rather
			// than an empty list, and rendering an option for it gives a
			// multiple control one blank chip with a remove button and no
			// label — on every empty creatable field on the page.
			if ( '' === $value ) {
				continue;
			}

			// The value is its own label: nobody chose it from a list, so
			// there is nothing else to call it.
			$markup .= $this->render_option( $value, $value, $selected );
		}

		return $markup;
	}

	/**
	 * Render one option.
	 *
	 * @param string   $value    Option value.
	 * @param string   $label    Option label.
	 * @param string[] $selected Currently selected values.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function render_option( string $value, string $label, array $selected ): string {
		return sprintf(
			'<option value="%s"%s%s>%s</option>',
			esc_attr( $value ),
			// Loose comparison on purpose: an option key of 1 and a stored
			// value of "1" are the same choice.
			in_array( $value, $selected, false ) ? ' selected' : '', // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- see comment.
			$this->option_attributes( $value ),
			esc_html( $label )
		);
	}

	/**
	 * Extra attributes for one option.
	 *
	 * Nothing by default. A subtype that has something to say about each
	 * choice puts it here, where it reaches both the native select and the
	 * combobox built over it -- the combobox reads its rows back off the
	 * real options, so anything hung on them is available to it without a
	 * second source of truth.
	 *
	 * @param string $value Option value.
	 *
	 * @return string Attribute markup, already escaped, with a leading space.
	 * @since 1.0.0
	 */
	protected function option_attributes( string $value ): string {
		return '';
	}

	/**
	 * Whether the control may keep a value it was never offered, as text.
	 *
	 * Asked through a method rather than read here, because a relational
	 * field that makes real items (`create`) keeps ids instead, and says so
	 * by overriding this.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.7.0
	 */
	protected function invents( Field $field ): bool {
		return (bool) $field->get( 'creatable', false );
	}

	/**
	 * The currently selected values, always as a list.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	protected function selected_values( Field $field ): array {
		$value = $field->value();

		return array_map( 'strval', is_array( $value ) ? $value : [ $value ] );
	}

	/**
	 * Whether the control accepts more than one value.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_multiple( Field $field ): bool {
		return (bool) $field->get( 'multiple', false );
	}

	/**
	 * What the combobox says when nothing is chosen and none was configured.
	 *
	 * A single select has an empty option to fall back on — the combobox
	 * borrows its label, which is what a native select shows. A multiple
	 * select has no empty option at all, so without this the control is an
	 * empty box with no indication that it can be typed in, and a creatable
	 * one gives no hint that typing a value it does not know is allowed.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function default_placeholder( Field $field ): string {
		if ( (bool) $field->get( 'creatable', false ) ) {
			return __( 'Choose, or type to add', 'sugarcommerce' );
		}

		return $this->is_multiple( $field )
			? __( 'Choose one or more', 'sugarcommerce' )
			: '';
	}

	/**
	 * Whether to upgrade the control with the searchable UI.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function uses_enhanced_ui( Field $field ): bool {
		return (bool) $field->get( 'searchable', false );
	}

	/**
	 * Coerce a submitted value.
	 *
	 * A value outside the configured options is discarded rather than
	 * stored: the option list is the allow-list.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): mixed {
		$allowed = $this->allowed_values( $field );

		if ( $this->is_multiple( $field ) ) {
			$values = array_map( 'strval', (array) $value );

			return [] === $allowed
				? array_map( 'sanitize_text_field', $values )
				: array_values( array_intersect( $values, $allowed ) );
		}

		$value = sanitize_text_field( (string) ( is_array( $value ) ? '' : $value ) );

		if ( [] === $allowed ) {
			return $value;
		}

		return in_array( $value, $allowed, true ) ? $value : '';
	}

	/**
	 * Flatten the option list into permitted values.
	 *
	 * Returns an empty list when options are supplied dynamically, since
	 * there is nothing to check against at save time.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	protected function allowed_values( Field $field ): array {
		// A creatable control has no allow-list by definition — the point of
		// it is that a value need not be one of the options. Returning the
		// options would silently discard every value anyone created.
		if ( (bool) $field->get( 'creatable', false ) ) {
			return [];
		}

		// Nor one whose list is the server's: the page never had it.
		if ( null !== $this->options_from( $field ) ) {
			return [];
		}

		$allowed = [];

		foreach ( $field->options() as $value => $label ) {
			if ( is_array( $label ) ) {
				foreach ( array_keys( $label ) as $sub_value ) {
					$allowed[] = (string) $sub_value;
				}
				continue;
			}

			$allowed[] = (string) $value;
		}

		return $allowed;
	}

	/**
	 * The placeholder becomes the empty option's label.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function supports_placeholder(): bool {
		return true;
	}

	/**
	 * A chosen value, or a list of them when the control takes several.
	 *
	 * The options are the allow-list, so they become the schema's enum —
	 * except where the field may invent values, which is the one case where
	 * the options are not the whole story.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		$one = [ 'type' => 'string' ];

		$allowed = $this->allowed_values( $field );

		if ( [] !== $allowed ) {
			// The empty option is a real choice: it is how a non-required
			// select says nothing was picked.
			$one['enum'] = $field->is_required() ? $allowed : array_merge( [ '' ], $allowed );
		}

		return $this->is_multiple( $field )
			? [
				'type'  => 'array',
				'items' => $one,
			]
			: $one;
	}

	/**
	 * Fits an inline row.
	 *
	 * A dropdown fits a row, searchable or not — and assigning something from a list is most of what quick edit is for.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function supports_inline(): bool {
		return true;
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
			[ 'allow_empty', 'creatable', 'empty_label', 'multiple', 'options_by', 'options_from', 'searchable' ]
		);
	}
}
