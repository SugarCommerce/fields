<?php
/**
 * Radio Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Choice;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Badge;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * A set of mutually exclusive choices.
 *
 * Reported as grouped, so the renderer wraps it in a fieldset with a legend:
 * there is no single element for a `<label for>` to point at, and without the
 * fieldset a screen reader announces each option with no idea what question
 * it answers.
 *
 * @since 1.0.0
 */
class RadioType extends AbstractType {

	/**
	 * Render the option list.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$name     = (string) $attributes->get( 'name' );
		$current  = (string) $field->value();
		$required = $field->is_required();
		$markup   = '';

		foreach ( $field->options() as $value => $label ) {
			$option = new Attributes();

			$option->set( 'type', $this->input_type() );
			$option->set( 'name', $name );
			$option->set( 'value', (string) $value );
			$option->add_class( 'radio' === $this->input_type() ? 'field-kit__radio' : 'field-kit__checkbox' );
			$option->set_if( (string) $value === $current, 'checked', true );
			$option->set_if( $required, 'required', true );
			$option->set_if( (bool) $field->get( 'disabled' ) || Badge::locks( $field ), 'disabled', true );

			$markup .= $this->render_option( $option, (string) $label, $field );
		}

		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr( $this->wrapper_class() ),
			$markup
		);
	}

	/**
	 * Render one option.
	 *
	 * The label wraps its input rather than pointing at it by id, which is
	 * how core writes radios on options-general.php. It also means the option
	 * needs no id at all — and an id it does not have cannot collide with the
	 * same option in another repeater row, which is a real failure mode: a
	 * duplicate id silently points every label after the first at the wrong
	 * control.
	 *
	 * @param Attributes $option The option's attributes.
	 * @param string     $label  The option's label.
	 * @param Field      $field  The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function render_option( Attributes $option, string $label, Field $field ): string {
		return sprintf(
			'<label class="field-kit__option"><input%s /> <span>%s</span></label>',
			$option->render(),
			esc_html( $label )
		);
	}

	/**
	 * The input type each option renders as.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function input_type(): string {
		return 'radio';
	}

	/**
	 * The wrapper's class.
	 *
	 * Written out in full rather than assembled from a stem, so a search for
	 * the class finds where it comes from — and so a stylesheet check can
	 * tell whether anything renders it.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function wrapper_class(): string {
		return 'field-kit__radio-group';
	}

	/**
	 * Coerce a submitted value.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): string {
		$value   = sanitize_text_field( (string) $value );
		$allowed = array_map( 'strval', array_keys( $field->options() ) );

		return in_array( $value, $allowed, true ) ? $value : '';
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
	 * Fits an inline row.
	 *
	 * A short list of options, which a row can take.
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
			[ 'disabled' ]
		);
	}
}
