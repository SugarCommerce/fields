<?php
/**
 * Number Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Text;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\AbstractInputType;

/**
 * A numeric input, clamped to any configured min and max.
 *
 * Left empty it stays empty, and the field set stores nothing: an empty
 * box is not its minimum, and not zero -- a fee with no cap is not a cap
 * of nought. `empty_value` says what an empty box means where something
 * should be stored all the same (`'empty_value' => 1`).
 *
 * @since 1.0.0
 */
class NumberType extends AbstractInputType {

	/**
	 * The HTML input type.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function input_type(): string {
		return 'number';
	}

	/**
	 * A number rarely wants a full-width input.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function width_class( Field $field ): string {
		return $field->has( 'size' ) ? parent::width_class( $field ) : 'small-text';
	}

	/**
	 * Coerce a submitted value.
	 *
	 * Something that is not a number -- an empty box, or text a browser
	 * would not have sent -- is the field's `empty_value`, or empty. A
	 * number is clamped to the min and max.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return int|float|string A number, or '' for an empty box.
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): int|float|string {
		$min = $field->get( 'min' );
		$max = $field->get( 'max' );

		if ( is_string( $value ) ) {
			$value = trim( $value );
		}

		if ( ! is_numeric( $value ) ) {
			$value = $field->get( 'empty_value' );

			if ( ! is_numeric( $value ) ) {
				return '';
			}
		}

		$number = $this->is_fractional( $field ) ? (float) $value : (int) $value;

		if ( null !== $min && $number < (float) $min ) {
			$number = $this->is_fractional( $field ) ? (float) $min : (int) $min;
		}

		if ( null !== $max && $number > (float) $max ) {
			$number = $this->is_fractional( $field ) ? (float) $max : (int) $max;
		}

		return $number;
	}

	/**
	 * Whether the configured step admits fractions.
	 *
	 * `is_numeric( $step ) && floor( $step ) != $step` is deliberately loose:
	 * is_numeric() admits the string "0.5", and floor() returns a float, so a
	 * strict comparison would be true for every string step and force every
	 * field to float. The string form is also why str_contains on '.' alone
	 * is not enough — a step of "1e-2" has no dot.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_fractional( Field $field ): bool {
		$step = $field->get( 'step', 1 );

		if ( 'any' === $step ) {
			return true;
		}

		if ( ! is_numeric( $step ) ) {
			return false;
		}

		return abs( (float) $step - floor( (float) $step ) ) > PHP_FLOAT_EPSILON;
	}

	/**
	 * An integer, or a number when the step is fractional.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		$schema = [ 'type' => $this->is_fractional( $field ) ? 'number' : 'integer' ];

		if ( null !== $field->get( 'min' ) ) {
			$schema['minimum'] = $this->is_fractional( $field ) ? (float) $field->get( 'min' ) : (int) $field->get( 'min' );
		}

		if ( null !== $field->get( 'max' ) ) {
			$schema['maximum'] = $this->is_fractional( $field ) ? (float) $field->get( 'max' ) : (int) $field->get( 'max' );
		}

		return $schema;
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
			[ 'empty_value', 'max', 'min', 'size', 'step' ]
		);
	}
}
