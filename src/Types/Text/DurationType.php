<?php
/**
 * Duration Field Type
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Text;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\AbstractType;

/**
 * A length of time: a number and what it is counted in, kept as one number.
 *
 * Somebody types 2 and picks Weeks; what is kept is 14, a whole number of
 * the field's `unit`, so whatever reads the value has only ever days (or
 * hours, or minutes) to deal with. It is drawn again in the largest unit it
 * is a whole number of: 14 days is 2 weeks, 10 days is 10 days.
 *
 * A month is a twelfth of a year of 365 days, so 3 months is 91 days and 12
 * are a year. Where the calendar matters -- a month from the 31st of
 * January -- keep the number and the unit apart, with a `dimension`.
 *
 * @since 1.0.0
 */
final class DurationType extends AbstractType {

	/**
	 * The units, the largest first, each in minutes. A month's is rounded
	 * to whole days: see count().
	 *
	 * @var array<string, int>
	 */
	private const array MINUTES = [
		'year'   => 525600,
		'month'  => 43800,
		'week'   => 10080,
		'day'    => 1440,
		'hour'   => 60,
		'minute' => 1,
	];

	/**
	 * What each unit is offered in unless the field says: its own, and the
	 * larger ones somebody would otherwise have to work out.
	 *
	 * @var array<string, string[]>
	 */
	private const array OFFERED = [
		'minute' => [ 'minute', 'hour', 'day' ],
		'hour'   => [ 'hour', 'day', 'week' ],
		'day'    => [ 'day', 'week', 'month', 'year' ],
		'week'   => [ 'week', 'year' ],
		'month'  => [ 'month', 'year' ],
		'year'   => [ 'year' ],
	];

	/**
	 * Configuration defaults: a number of days.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function defaults(): array {
		return [ 'unit' => 'day' ];
	}

	/**
	 * Render the number and its unit, as a dimension draws them.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$units = $this->units( $field );
		$unit  = $this->unit( $field );
		$count = $this->number( $field->value(), $field );
		$first = self::singular( (string) $field->get( 'unit_default', $unit ) );
		$parts = is_int( $count ) && 0 !== $count ? self::parts( $count, $unit, $units ) : [
			// None at all is what an empty box says, where it says something:
			// "Never", and not "0 days".
			'value' => '' === $field->placeholder() ? $count : '',
			'unit'  => $first,
		];

		return ( new DimensionType( $this->registry ) )->render(
			$field->with_value( $parts )->with_config(
				[
					'units'     => array_intersect_key( self::names(), array_flip( $units ) ),
					'units_one' => array_map( static fn( string $offered ): string => self::name( 1, $offered ), array_combine( $units, $units ) ),
					'step'      => 1,

					// The most is a number of the field's own unit, and says
					// nothing of a number of months.
					'min'       => $field->has( 'min' ) ? min( 1, max( 0, (int) $field->get( 'min' ) ) ) : 0,
					'max'       => null,
				]
			),
			$attributes
		);
	}

	/**
	 * Coerce what was submitted: the two boxes, or the number as it is kept.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return int|string '' for an empty box.
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): int|string {
		$count = $this->number( $value, $field );

		if ( ! is_int( $count ) ) {
			$empty = $field->get( 'empty_value' );

			if ( ! is_numeric( $empty ) ) {
				return '';
			}

			$count = (int) $empty;
		}

		$count = $field->has( 'max' ) ? min( (int) $field->get( 'max' ), $count ) : $count;

		return max( $field->has( 'min' ) ? (int) $field->get( 'min' ) : 0, $count );
	}

	/**
	 * What was given, as a number of the field's unit.
	 *
	 * @param mixed $value The two boxes, or a number of the unit already.
	 * @param Field $field The field.
	 *
	 * @return int|string '' for nothing.
	 * @since 1.0.0
	 */
	private function number( mixed $value, Field $field ): int|string {
		$unit  = $this->unit( $field );
		$count = self::read( $value, $unit );

		return is_numeric( $count ) ? (int) $count : '';
	}

	/**
	 * The unit a field's number is counted in.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function unit( Field $field ): string {
		$unit = self::singular( (string) $field->get( 'unit', 'day' ) );

		return isset( self::OFFERED[ $unit ] ) ? $unit : 'day';
	}

	/**
	 * The units a field offers, the smallest first.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private function units( Field $field ): array {
		$unit  = $this->unit( $field );
		$asked = array_map( self::singular( ... ), array_map( 'strval', (array) $field->get( 'units', self::OFFERED[ $unit ] ) ) );

		// None smaller than its own, which it could not be kept in.
		$fits = array_filter( self::MINUTES, static fn( int $minutes ): bool => $minutes >= self::MINUTES[ $unit ] );

		return array_reverse( array_values( array_intersect( array_keys( $fits ), [ $unit, ...$asked ] ) ) );
	}

	/**
	 * What two such boxes sent, as a number of one unit.
	 *
	 * For whoever checks a value before it is put within its limits: text
	 * that is no number comes back as it was typed.
	 *
	 * @param mixed  $value `[ 'value' => 2, 'unit' => 'week' ]`, or a number of the unit already.
	 * @param string $unit  What it is to be counted in.
	 *
	 * @return int|string '' for nothing.
	 * @since 1.0.0
	 */
	public static function read( mixed $value, string $unit = 'day' ): int|string {
		$typed = is_array( $value ) ? ( $value['value'] ?? '' ) : $value;
		$in    = is_array( $value ) && is_string( $value['unit'] ?? null ) ? $value['unit'] : $unit;
		$typed = is_scalar( $typed ) && ! is_bool( $typed ) ? trim( (string) $typed ) : '';

		if ( ! is_numeric( $typed ) || floor( (float) $typed ) !== (float) $typed ) {
			return $typed;
		}

		return self::count( (int) $typed, $in, $unit );
	}

	/**
	 * So many of one unit, in another: 2 weeks is 14 days.
	 *
	 * @param int    $value How many.
	 * @param string $of    Of what: minute, hour, day, week, month or year.
	 * @param string $unit  What to count them in.
	 *
	 * @return int
	 * @since 1.0.0
	 */
	public static function count( int $value, string $of, string $unit = 'day' ): int {
		$unit = self::singular( $unit );
		$unit = isset( self::MINUTES[ $unit ] ) ? $unit : 'day';
		$of   = self::singular( $of );
		$of   = isset( self::MINUTES[ $of ] ) ? $of : $unit;

		if ( $of === $unit ) {
			return $value;
		}

		$minutes = $value * self::MINUTES[ $of ];

		// Months come to whole days.
		if ( 'month' === $of && 'year' !== $unit ) {
			$minutes = (int) round( $minutes / self::MINUTES['day'] ) * self::MINUTES['day'];
		}

		return (int) round( $minutes / self::MINUTES[ $unit ] );
	}

	/**
	 * A number of one unit, in the largest that says it exactly.
	 *
	 * @param int           $count How many.
	 * @param string        $unit  Of what.
	 * @param string[]|null $units The units it may be said in; null for all.
	 *
	 * @return array{value: int, unit: string}
	 * @since 1.0.0
	 */
	public static function parts( int $count, string $unit = 'day', ?array $units = null ): array {
		$unit = self::singular( $unit );
		$unit = isset( self::MINUTES[ $unit ] ) ? $unit : 'day';

		foreach ( self::MINUTES as $larger => $minutes ) {
			if ( $minutes <= self::MINUTES[ $unit ] || ( null !== $units && ! in_array( $larger, $units, true ) ) ) {
				continue;
			}

			$value = (int) round( $count * self::MINUTES[ $unit ] / $minutes );

			if ( 0 !== $value && self::count( $value, $larger, $unit ) === $count ) {
				return [
					'value' => $value,
					'unit'  => $larger,
				];
			}
		}

		return [
			'value' => $count,
			'unit'  => $unit,
		];
	}

	/**
	 * A number of one unit, in words: 14 days is "2 weeks".
	 *
	 * @param int           $count How many.
	 * @param string        $unit  Of what.
	 * @param string[]|null $units The units it may be said in; null for all.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function words( int $count, string $unit = 'day', ?array $units = null ): string {
		$parts = self::parts( $count, $unit, $units );

		return number_format_i18n( $parts['value'] ) . ' ' . self::name( $parts['value'], $parts['unit'] );
	}

	/**
	 * The units, as the drop-down lists them.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	private static function names(): array {
		return [
			'minute' => __( 'Minutes', 'sugarcommerce' ),
			'hour'   => __( 'Hours', 'sugarcommerce' ),
			'day'    => __( 'Days', 'sugarcommerce' ),
			'week'   => __( 'Weeks', 'sugarcommerce' ),
			'month'  => __( 'Months', 'sugarcommerce' ),
			'year'   => __( 'Years', 'sugarcommerce' ),
		];
	}

	/**
	 * A unit after a number: "week", "weeks".
	 *
	 * @param int    $count The number.
	 * @param string $unit  The unit.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function name( int $count, string $unit ): string {
		return match ( $unit ) {
			'minute' => _n( 'minute', 'minutes', $count, 'sugarcommerce' ),
			'hour'   => _n( 'hour', 'hours', $count, 'sugarcommerce' ),
			'week'   => _n( 'week', 'weeks', $count, 'sugarcommerce' ),
			'month'  => _n( 'month', 'months', $count, 'sugarcommerce' ),
			'year'   => _n( 'year', 'years', $count, 'sugarcommerce' ),
			default  => _n( 'day', 'days', $count, 'sugarcommerce' ),
		};
	}

	/**
	 * A unit by its name here: a setting says `days`.
	 *
	 * @param string $unit The unit.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function singular( string $unit ): string {
		return rtrim( $unit, 's' );
	}

	/**
	 * A whole number, of the field's unit.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		return array_filter(
			[
				'type'    => 'integer',
				'minimum' => $field->has( 'min' ) ? (int) $field->get( 'min' ) : 0,
				'maximum' => $field->has( 'max' ) ? (int) $field->get( 'max' ) : null,
			],
			static fn( mixed $part ): bool => null !== $part
		);
	}

	/**
	 * Configuration this type reads, and what render() draws its two boxes
	 * with.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge( parent::config_keys(), [ 'unit', 'units', 'unit_default', 'min', 'max', 'empty_value', 'units_one', 'step' ] );
	}
}
