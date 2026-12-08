<?php
/**
 * Money Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Composite;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\AbstractType;
use SugarCommerce\Plugin\Build;

/**
 * An amount, with its currency symbol inside the control.
 *
 * One field rather than the two `amount_type` draws. That one is built for a
 * unit the person chooses -- a percentage or a flat amount -- so it puts a
 * select beside the number, and its fixed-unit form still sits the symbol
 * outside the input as a separate element on the same line. Beside a
 * full-width input in a narrow panel the symbol had nowhere to go and wrapped
 * onto a line of its own, which is a currency symbol floating above an
 * unlabelled box.
 *
 * A store's currency is a setting, not a per-price decision, so there is no
 * control to change it here. It can still differ from row to row -- prices
 * synced back from a gateway carry whatever they were created in -- so the
 * symbol can be driven by a sibling field holding the code rather than fixed
 * at render: give `currencies` the codes you support and `currency_key` the
 * sibling to read, and the script keeps the symbol in step.
 *
 * The input is text with an `inputmode`, not `type="number"`. A number input
 * puts spinners in a control this narrow, refuses a pasted "1,999.00"
 * outright, and reports a value the browser has already reformatted; money is
 * typed, and what was typed is what the caller parses.
 *
 * Unless the field is told to do it, with `minor`: for an amount in one
 * currency -- `currency`, a code or a Closure giving one -- known when the
 * field is drawn, such as a setting in the shop's own. The value is then minor units, as money is
 * kept: 4900 is drawn as "49.00" (the currency's decimals, never a
 * float), what is typed is read by sugarcommerce/money's `Money::parse()`
 * into minor units, an amount finer than the currency (49.999 dollars,
 * 100.5 yen) or too large to hold is refused under the field rather than
 * cut down to one nobody typed, and `min` and `max` are minor units too.
 * An integer handed back -- a stored value written again -- is minor
 * units already and is kept as it is. sugarcommerce/money is a suggestion
 * of this package; without it a `minor` field keeps the text, as one
 * without does.
 *
 * @since 1.0.0
 */
final class MoneyType extends AbstractType {

	/**
	 * The type id.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function id(): string {
		return 'money';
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
			'symbol'       => '',
			'currency'     => '',
			'currencies'   => [],
			'currency_key' => '',
			'minor'        => false,
			'min'          => null,
			'max'          => null,
		];
	}

	/**
	 * Render the control.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$attributes->set( 'type', 'text' );
		$attributes->set( 'value', $this->shown( $field ) );

		// Decimal rather than numeric: numeric is a digits-only keypad on
		// iOS, with no way to type the separator in a price.
		$attributes->set( 'inputmode', 'decimal' );
		$attributes->set( 'autocomplete', 'off' );
		$attributes->add_class( 'field-kit__money-value' );
		$attributes->set_if( '' !== $field->placeholder(), 'placeholder', $field->placeholder() );

		$symbol = $this->symbol( $field );

		$wrapper = new Attributes();
		$wrapper->add_class( 'field-kit__money' );

		// A three-letter code needs more room than "£". Measured here rather
		// than in CSS, which cannot see how long the affix is.
		if ( mb_strlen( $symbol ) > 1 ) {
			$wrapper->add_class( 'field-kit__money--wide' );
		}

		// Only when there is something to switch between. A single-currency
		// store gets static text and no script.
		$currencies = (array) $field->get( 'currencies', [] );
		$sibling    = (string) $field->get( 'currency_key', '' );

		if ( '' !== $sibling && count( $currencies ) > 1 ) {
			$wrapper->set( 'data-currency-key', $sibling );
			$wrapper->set( 'data-symbols', $currencies );
		}

		return sprintf(
			'<div%s><span class="field-kit__money-symbol" aria-hidden="true">%s</span><input%s /></div>',
			$wrapper->render(),
			esc_html( $symbol ),
			$attributes->render()
		);
	}

	/**
	 * The symbol to draw.
	 *
	 * `symbol` outright where one is given, otherwise the entry in
	 * `currencies` for the current code. Falls back to the code itself, which
	 * is wrong-looking but readable -- an empty affix is a control with a gap
	 * where its symbol should be and no way to tell what it is denominated
	 * in.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function symbol( Field $field ): string {
		$symbol = (string) $field->get( 'symbol', '' );

		if ( '' !== $symbol ) {
			return $symbol;
		}

		$code       = $this->code( $field );
		$currencies = (array) $field->get( 'currencies', [] );

		if ( isset( $currencies[ $code ] ) ) {
			return (string) $currencies[ $code ];
		}

		// A `minor` field knows its currency, and the money library its
		// symbol.
		if ( null !== $this->money( $field ) ) {
			$table = Build::sibling( __NAMESPACE__, 4, 'Money\\Currencies' );

			return (string) $table::symbol( $this->currency( $field ) );
		}

		return $code;
	}

	/**
	 * What the box shows: what is stored, and for a `minor` field the
	 * minor units written in the currency's decimals.
	 *
	 * A refused amount comes back as the text that was typed, and is
	 * shown as it was typed.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function shown( Field $field ): string {
		$value = $field->value();
		$money = $this->money( $field );

		if ( null !== $money && is_int( $value ) ) {
			return $money::input_value( $value, $this->currency( $field ) );
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Coerce a submitted value.
	 *
	 * Kept as the text it was typed as, less anything that cannot be part of
	 * an amount. Parsing it is the caller's, because how many minor units a
	 * major one holds is a property of the currency -- yen has none -- and
	 * the field may not know the currency (`currency_key` changes it as the
	 * form is filled in).
	 *
	 * A `minor` field parses it: minor units, or the text that was typed
	 * when it is not an amount in the currency, for validate() to say why.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return int|string
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): int|string {
		$money = $this->money( $field );

		// Minor units already: a stored value handed back by a write of
		// the whole set. Read as typed, 4900 would become 490000.
		if ( null !== $money && is_int( $value ) ) {
			return $value;
		}

		if ( ! is_scalar( $value ) || is_bool( $value ) ) {
			return '';
		}

		// Digits, separators and a leading minus. A refund or an adjustment
		// is a negative amount, so the sign survives.
		$typed = trim( (string) preg_replace( '/[^0-9.,\-]/', '', $this->scalar( $value ) ) );

		if ( null === $money || '' === $typed ) {
			return $typed;
		}

		try {
			return $money::parse( $typed, $this->currency( $field ) );
		} catch ( \InvalidArgumentException ) {
			return $typed;
		}
	}

	/**
	 * Whether a sanitized amount is acceptable: for a `minor` field, an
	 * amount the currency can hold, within `min` and `max`.
	 *
	 * @param mixed $value The sanitized value.
	 * @param Field $field The field.
	 *
	 * @return string An empty string when the value is acceptable, otherwise the message.
	 * @since 1.0.0
	 */
	#[\Override]
	public function validate( mixed $value, Field $field ): string {
		$money = $this->money( $field );

		if ( null === $money || null === $value || '' === $value ) {
			return parent::validate( $value, $field );
		}

		$currency = $this->currency( $field );

		if ( ! is_int( $value ) ) {
			return $this->unreadable( $this->scalar( $value ), $currency );
		}

		$min = $field->get( 'min' );
		$max = $field->get( 'max' );

		if ( is_numeric( $min ) && $value < (int) $min ) {
			return sprintf(
				/* translators: %s: the smallest amount allowed, such as "£5.00". */
				__( 'Enter %s or more.', 'sugarcommerce' ),
				$money::format( (int) $min, $currency )
			);
		}

		if ( is_numeric( $max ) && $value > (int) $max ) {
			return sprintf(
				/* translators: %s: the largest amount allowed, such as "£500.00". */
				__( 'Enter %s or less.', 'sugarcommerce' ),
				$money::format( (int) $max, $currency )
			);
		}

		return parent::validate( $value, $field );
	}

	/**
	 * Why typed text is not an amount in a currency.
	 *
	 * @param string $typed    What was typed, cleaned.
	 * @param string $currency ISO-4217 code.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function unreadable( string $typed, string $currency ): string {
		$currencies = Build::sibling( __NAMESPACE__, 4, 'Money\\Currencies' );
		$decimals   = $currencies::decimals( $currency );

		if ( strlen( (string) preg_replace( '/\D/', '', $typed ) ) > 18 ) {
			return __( 'That amount is too large.', 'sugarcommerce' );
		}

		if ( 0 === $decimals ) {
			/* translators: %s: currency code, such as JPY. */
			return sprintf( __( '%s amounts are whole numbers, with no decimal places.', 'sugarcommerce' ), $currency );
		}

		return sprintf(
			/* translators: 1: currency code, such as USD. 2: how many decimal places it has. */
			_n( '%1$s amounts have at most %2$d decimal place.', '%1$s amounts have at most %2$d decimal places.', $decimals, 'sugarcommerce' ),
			$currency,
			$decimals
		);
	}

	/**
	 * The money class, for a `minor` field: null for any other, or when
	 * sugarcommerce/money is not here.
	 *
	 * @param Field $field The field.
	 *
	 * @return class-string|null
	 * @since 1.0.0
	 */
	private function money( Field $field ): ?string {
		if ( ! (bool) $field->get( 'minor', false ) ) {
			return null;
		}

		// A suggestion, so asked by name in this build: never another
		// plugin's copy.
		$money = Build::sibling( __NAMESPACE__, 4, 'Money\\Money' );

		return class_exists( $money ) ? $money : null;
	}

	/**
	 * The currency a `minor` field is in: its `currency`, else the money
	 * library's default.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function currency( Field $field ): string {
		$money = (string) $this->money( $field );

		return $money::currency( strtoupper( $this->code( $field ) ) );
	}

	/**
	 * The field's `currency`: a code, or a Closure that gives one -- asked
	 * when the field is drawn or saved, as a setting that follows the
	 * shop's currency is.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function code( Field $field ): string {
		$code = $field->get( 'currency', '' );
		$code = $code instanceof \Closure ? $code() : $code;

		return is_string( $code ) ? trim( $code ) : '';
	}

	/**
	 * A `minor` field's value is an integer of minor units.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		if ( ! (bool) $field->get( 'minor', false ) ) {
			return parent::schema( $field );
		}

		$schema = [ 'type' => 'integer' ];

		if ( is_numeric( $field->get( 'min' ) ) ) {
			$schema['minimum'] = (int) $field->get( 'min' );
		}

		if ( is_numeric( $field->get( 'max' ) ) ) {
			$schema['maximum'] = (int) $field->get( 'max' );
		}

		return $schema;
	}

	/**
	 * It has a placeholder like any other text input.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function supports_placeholder(): bool {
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
			[ 'currencies', 'currency', 'currency_key', 'max', 'min', 'minor', 'symbol' ]
		);
	}
}
