<?php
/**
 * Amount + Unit Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Composite;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Invokable;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * A number with a unit attached to it.
 *
 * Two shapes, because they are the same control with the unit fixed or not.
 *
 * A *chosen* unit — a percentage or a flat amount, a currency, a weight — is a
 * select beside the number, and is written to a second key named by
 * `type_meta_key`, because consumers query and sort on it independently of the
 * amount. Both controls are labelled: a bare unit select beside a number is
 * announced as an unlabelled combo box.
 *
 * A *fixed* unit — `'unit' => '%'` — is static text rather than a control,
 * marked aria-hidden because it is decoration on a field whose label already
 * says what it measures. Nothing is written for it; there is nothing to write.
 *
 * `unit_position` puts either on the left instead, which is what a currency
 * wants in most of the world's locales.
 *
 * @since 1.0.0
 */
final class AmountType extends AbstractType {

	/**
	 * The config spelling keeps the `_type` suffix both predecessors used.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function id(): string {
		return 'amount_type';
	}

	/**
	 * Config defaults.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function defaults(): array {
		return [
			'type_options'  => [
				'percent' => '%',
				'flat'    => '$',
			],
			'type_default'  => 'percent',
			'unit'          => '',
			'unit_position' => 'suffix',
			'min'           => 0,
			'step'          => 0.01,
		];
	}

	/**
	 * Render the amount and its unit.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$attributes->set( 'type', 'number' );
		$attributes->set( 'value', (string) $field->value() );
		$attributes->add_class( 'small-text', 'field-kit__amount-value' );
		$attributes->set_if( $field->has( 'min' ), 'min', $field->get( 'min' ) );
		$attributes->set_if( $field->has( 'max' ), 'max', $field->get( 'max' ) );
		$attributes->set_if( $field->has( 'step' ), 'step', $field->get( 'step' ) );
		$attributes->set_if( '' !== $field->placeholder(), 'placeholder', $field->placeholder() );

		$prefix = 'prefix' === (string) $field->get( 'unit_position', 'suffix' );
		$fixed  = (string) $field->get( 'unit', '' );

		$unit = '' === $fixed ? $this->unit_select( $field ) : sprintf(
			'<span class="field-kit__amount-unit field-kit__amount-unit--fixed" aria-hidden="true">%s</span>',
			esc_html( $fixed )
		);

		$input = sprintf( '<input%s />', $attributes->render() );

		return sprintf(
			'<div class="field-kit__amount%s">%s</div>',
			$prefix ? ' field-kit__amount--prefix' : '',
			$prefix ? $unit . $input : $input . $unit
		);
	}

	/**
	 * The unit as a select, for a unit the person chooses.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function unit_select( Field $field ): string {
		$unit_id = $field->input_id() . '_unit';
		$current = (string) $field->get( 'current_type', $field->get( 'type_default', 'percent' ) );
		$options = '';

		foreach ( $this->unit_options( $field ) as $value => $label ) {
			$options .= sprintf(
				'<option value="%s"%s>%s</option>',
				esc_attr( (string) $value ),
				(string) $value === $current ? ' selected' : '',
				esc_html( (string) $label )
			);
		}

		return sprintf(
			'%s<select id="%s" name="%s" class="field-kit__amount-unit">%s</select>',
			$this->sub_label( $unit_id, __( 'Unit', 'sugarcommerce' ), false ),
			esc_attr( $unit_id ),
			esc_attr( $this->unit_name( $field ) ),
			$options
		);
	}

	/**
	 * What the unit select is called in the submission.
	 *
	 * A sibling of the amount, wherever the amount happens to be. The name
	 * used to be the bare meta key, which is right at the top level of a form
	 * and wrong everywhere else: inside a group the amount submits as
	 * `discount[amount]` and the unit submitted as `rate_type`, so the group
	 * never saw it and the unit was silently dropped on every save. Inside a
	 * repeater, every row's unit shared one name and the last row won.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function unit_name( Field $field ): string {
		$key  = $this->unit_key( $field );
		$name = $field->input_name();

		// Nested: swap the last segment for the unit's key.
		if ( str_ends_with( $name, '[' . $field->key() . ']' ) ) {
			return substr( $name, 0, -strlen( $field->key() ) - 2 ) . '[' . $key . ']';
		}

		return $key;
	}

	/**
	 * The key the chosen unit is stored under.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.6.0
	 */
	public function unit_key( Field $field ): string {
		return (string) $field->get( 'type_meta_key', $field->key() . '_type' );
	}

	/**
	 * The unit a submission chose, when it is one the field offers.
	 *
	 * Only the surface knows where the unit goes -- a term's meta, the
	 * record a panel saves -- so each writes it itself; what was chosen,
	 * and whether it may be stored, is decided here once. A unit that is
	 * not on offer is refused rather than stored, and a fixed unit has no
	 * control and nothing to store.
	 *
	 * @param Field                $field The field.
	 * @param array<string, mixed> $input The submission at the field's own level, slashed.
	 *
	 * @return string The unit, or '' when there is none to store.
	 * @since 1.6.0
	 */
	public function posted_unit( Field $field, array $input ): string {
		if ( '' !== (string) $field->get( 'unit', '' ) ) {
			return '';
		}

		$posted = sanitize_text_field( wp_unslash( (string) ( $input[ $this->unit_key( $field ) ] ?? '' ) ) );
		$offers = array_map( 'strval', array_keys( $this->unit_options( $field ) ) );

		return in_array( $posted, $offers, true ) ? $posted : '';
	}

	/**
	 * The unit options, resolved if supplied as a callable.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private function unit_options( Field $field ): array {
		$options = $field->get( 'type_options', [] );

		if ( Invokable::is( $options ) ) {
			$options = $options( $field );
		}

		return is_array( $options ) && [] !== $options
			? $options
			: [
				'percent' => '%',
				'flat' => '$',
			];
	}

	/**
	 * Coerce the amount.
	 *
	 * The unit is a separate key and is sanitized by whoever writes it, since
	 * only the context knows where it goes.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return float|string
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): float|string {
		if ( ! is_numeric( $value ) ) {
			return '';
		}

		$amount = (float) $value;
		$min    = $field->get( 'min' );
		$max    = $field->get( 'max' );

		if ( null !== $min ) {
			$amount = max( (float) $min, $amount );
		}

		if ( null !== $max ) {
			$amount = min( (float) $max, $amount );
		}

		return $amount;
	}

	/**
	 * Takes a placeholder on the amount box.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function supports_placeholder(): bool {
		return true;
	}

	/**
	 * A number, or the empty string when nothing was entered.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		return [ 'type' => [ 'number', 'string' ] ];
	}

	/**
	 * Fits an inline row.
	 *
	 * A number and a unit: two controls on one line.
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
			[ 'current_type', 'max', 'min', 'step', 'type_default', 'type_meta_key', 'type_options', 'unit', 'unit_position' ]
		);
	}
}
