<?php
/**
 * Checkbox Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Choice;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Markup;
use SugarCommerce\Fields\Support\Rules;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * A single checkbox with its text beside it.
 *
 * @since 1.0.0
 */
class CheckboxType extends AbstractType {

	/**
	 * Render the checkbox.
	 *
	 * A hidden input of the same name precedes it. An unchecked box sends
	 * nothing at all, which is indistinguishable from the field not being on
	 * the form — so without this, unchecking could never be saved.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$name = (string) $attributes->get( 'name' );

		$attributes->set( 'type', 'checkbox' );
		$attributes->set( 'value', '1' );
		$attributes->add_class( 'field-kit__checkbox' );
		$attributes->set_if( $this->is_checked( $field ), 'checked', true );

		$this->apply_role( $attributes, $field );

		// options-general.php's exact shape: the input inside the label, the
		// text directly after it, no wrapping span. A span here was what let
		// `.field-kit__field > label` bold the text, which core's never is.
		return sprintf(
			'<input type="hidden" name="%s" value="0" />' .
			'<label class="field-kit__checkbox-label" for="%s"><input%s /> %s%s</label>',
			esc_attr( $name ),
			esc_attr( $field->input_id() ),
			$attributes->render(),
			esc_html( $this->checkbox_label( $field ) ),
			// The renderer writes no label around a self-labelling control,
			// so the required marker has to come from here — via the same
			// shared fragment, so the two never diverge.
			Markup::required_marker( $field->is_required() )
		);
	}

	/**
	 * Add any role this variant needs.
	 *
	 * @param Attributes $attributes Attributes being built.
	 * @param Field      $field      The field.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	protected function apply_role( Attributes $attributes, Field $field ): void {
	}

	/**
	 * The text shown beside the box.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function checkbox_label( Field $field ): string {
		return (string) $field->get( 'checkbox_label', $field->label() );
	}

	/**
	 * Whether the box is ticked.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_checked( Field $field ): bool {
		return in_array( $field->value(), [ 1, '1', true, 'yes', 'on' ], true );
	}

	/**
	 * Coerce a submitted value.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return int
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): int {
		return in_array( $value, [ 1, '1', true, 'yes', 'on' ], true ) ? 1 : 0;
	}

	/**
	 * A required box has to be ticked.
	 *
	 * An unticked box is stored as 0, which is a value -- the field set does
	 * not see it as empty, and should not, or a saved "off" would come back
	 * as the default. So `required` is answered here: "I accept the terms"
	 * left unticked is refused on the server as the browser refuses it.
	 *
	 * @param mixed $value The sanitized value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function validate( mixed $value, Field $field ): string {
		if ( $field->is_required() && 1 !== $value ) {
			return sprintf(
				/* translators: %s: field label */
				__( '%s is required.', 'sugarcommerce' ),
				Rules::name( $field )
			);
		}

		return parent::validate( $value, $field );
	}

	/**
	 * The control carries its own text.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function is_self_labelling(): bool {
		return true;
	}

	/**
	 * Stored as 0 or 1, not as a boolean.
	 *
	 * sanitize() returns an int, and a schema saying `boolean` would make
	 * REST refuse the very value the admin writes.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		return [
			'type' => 'integer',
			'enum' => [ 0, 1 ],
		];
	}

	/**
	 * Fits an inline row.
	 *
	 * A box and its label, which is one line.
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
			[ 'checkbox_label' ]
		);
	}
}
