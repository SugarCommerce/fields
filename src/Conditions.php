<?php
/**
 * Conditional Logic
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields;

/**
 * A field's visibility conditions, in one shape.
 *
 * The predecessor libraries disagreed twice over: post-fields spelled it
 * `show_when` and setting-fields `depends`, and each accepted a different
 * mix of the short map form and the long list form. This accepts every
 * spelling and emits one normalized list, which is also what the script
 * expects — the script previously received whatever the config happened to
 * be, and died on `conditions.forEach is not a function` when that was a map.
 *
 * Every entry of the list must hold. An entry may instead be a group of
 * alternatives, `[ 'any' => [ [ ...conditions... ], [ ...conditions... ] ] ]`:
 * it holds when every condition of at least one of its groups does. That is
 * how a field says "Turnstile or hCaptcha, or reCAPTCHA but not v3" -- a
 * plain list cannot, when one of the fields it reads keeps a value while it
 * is out of play.
 *
 * @since 1.0.0
 */
final readonly class Conditions {

	/**
	 * Operators the evaluator understands.
	 *
	 * @var string[]
	 */
	private const array OPERATORS = [
		'=',
		'!=',
		'>',
		'>=',
		'<',
		'<=',
		'in',
		'not_in',
		'contains',
		'not_contains',
		'empty',
		'not_empty',
	];

	/**
	 * The key a group of alternatives is written under.
	 *
	 * @var string
	 */
	public const string ANY = 'any';

	/**
	 * Normalized conditions: each a condition, or a group of alternatives.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $conditions;

	/**
	 * Construct from already-normalized conditions.
	 *
	 * @param array<int, array<string, mixed>> $conditions Conditions.
	 *
	 * @since 1.0.0
	 */
	private function __construct( array $conditions ) {
		$this->conditions = $conditions;
	}

	/**
	 * Build from any of the accepted config shapes.
	 *
	 * Accepts:
	 *   [ 'other_field' => 1 ]                                  short map
	 *   [ 'other_field' => [ 'a', 'b' ] ]                       short map, "in"
	 *   [ [ 'field' => 'x', 'operator' => '>', 'value' => 3 ] ] long list
	 *   [ 'field' => 'x', 'operator' => '>', 'value' => 3 ]     single long
	 *   [ 'any' => [ [ 'a' => 1 ], [ 'b' => 2, 'c' => 3 ] ] ]   a or (b and c)
	 *
	 * Each group under `any` is itself any of these shapes, `any` included,
	 * and an `any` sits beside other conditions -- in a short map, or as an
	 * entry of a long list -- which must hold as well. A group that comes to
	 * nothing is left out, and an `any` left with no groups is dropped, as an
	 * empty show_when is. `any` is read as a group only when it holds a list
	 * of lists; `[ 'any' => 1 ]` is still a field named "any".
	 *
	 * @param mixed $config Raw config value.
	 *
	 * @return self
	 * @since 1.0.0
	 */
	public static function from( mixed $config ): self {
		if ( ! is_array( $config ) || [] === $config ) {
			return new self( [] );
		}

		// A single long-form condition, not a list of them.
		if ( isset( $config['field'] ) ) {
			$config = [ $config ];
		}

		$conditions = [];

		foreach ( $config as $key => $entry ) {
			// A group of alternatives: under `any` in a map, or an entry
			// of a list that is one.
			if ( self::ANY === $key && self::is_group_list( $entry ) ) {
				$conditions[] = self::group( $entry );
				continue;
			}

			if ( is_int( $key ) && is_array( $entry ) && ! isset( $entry['field'] ) && self::is_group_list( $entry[ self::ANY ] ?? null ) ) {
				$conditions[] = self::group( $entry[ self::ANY ] );
				continue;
			}

			if ( is_array( $entry ) && isset( $entry['field'] ) ) {
				$conditions[] = self::normalize(
					(string) $entry['field'],
					$entry['value'] ?? '',
					(string) ( $entry['operator'] ?? '' )
				);
				continue;
			}

			// Short map: key is the field, value is what it must equal.
			if ( is_string( $key ) ) {
				$conditions[] = self::normalize( $key, $entry, '' );
			}
		}

		return new self( array_values( array_filter( $conditions ) ) );
	}

	/**
	 * Whether a value is a list of groups: a non-empty list of arrays.
	 *
	 * @param mixed $value The value under `any`.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function is_group_list( mixed $value ): bool {
		if ( ! is_array( $value ) || [] === $value || ! array_is_list( $value ) ) {
			return false;
		}

		foreach ( $value as $group ) {
			if ( ! is_array( $group ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Normalize a group of alternatives.
	 *
	 * @param array<int, array<mixed>> $groups Each group, in any accepted shape.
	 *
	 * @return array{any: array<int, array<int, array<string, mixed>>>}|null Null when no group has a condition.
	 * @since 1.0.0
	 */
	private static function group( array $groups ): ?array {
		$any = [];

		foreach ( $groups as $group ) {
			$normalized = self::from( $group )->conditions;

			if ( [] !== $normalized ) {
				$any[] = $normalized;
			}
		}

		return [] === $any ? null : [ self::ANY => $any ];
	}

	/**
	 * Normalize one condition.
	 *
	 * @param string $field    Field key the condition watches.
	 * @param mixed  $value    Value to compare against.
	 * @param string $operator Requested operator, may be empty.
	 *
	 * @return array{field: string, operator: string, value: mixed}|null
	 * @since 1.0.0
	 */
	private static function normalize( string $field, mixed $value, string $operator ): ?array {
		if ( '' === $field ) {
			return null;
		}

		if ( '' === $operator ) {
			// An array on the right of a short-form condition means "one of".
			$operator = is_array( $value ) ? 'in' : '=';
		}

		if ( ! in_array( $operator, self::OPERATORS, true ) ) {
			$operator = '=';
		}

		return [
			'field'    => $field,
			'operator' => $operator,
			'value'    => $value,
		];
	}

	/**
	 * Whether there are no conditions.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function is_empty(): bool {
		return [] === $this->conditions;
	}

	/**
	 * The normalized conditions, always a list.
	 *
	 * A list rather than a map matters: this is JSON-encoded for the script,
	 * and a map encodes as a JSON object, which has no `forEach`. Each entry
	 * is `{field, operator, value}`, or `{any: [[...], [...]]}` -- a list of
	 * groups, each a list in this same shape. Read back by from(), it is
	 * the same conditions.
	 *
	 * @return array<int, array<string, mixed>>
	 * @since 1.0.0
	 */
	public function to_array(): array {
		return $this->conditions;
	}

	/**
	 * Every field the conditions read, groups included, each once.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public function fields(): array {
		return array_values( array_unique( self::named( $this->conditions ) ) );
	}

	/**
	 * The fields a list of entries reads.
	 *
	 * @param array<int, array<string, mixed>> $entries Normalized entries.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private static function named( array $entries ): array {
		$names = [];

		foreach ( $entries as $entry ) {
			if ( isset( $entry[ self::ANY ] ) ) {
				foreach ( $entry[ self::ANY ] as $group ) {
					$names = array_merge( $names, self::named( $group ) );
				}

				continue;
			}

			$names[] = (string) $entry['field'];
		}

		return $names;
	}

	/**
	 * The same conditions, each field they read renamed.
	 *
	 * How a metabox with a `prefix` lets its conditions name its fields by
	 * their own keys: it renames each to the meta key it is stored under.
	 *
	 * @param callable(string): string $rename A field's name to its new one.
	 *
	 * @return self
	 * @since 1.0.0
	 */
	public function renamed( callable $rename ): self {
		return new self( self::rename( $this->conditions, $rename ) );
	}

	/**
	 * Rename the fields a list of entries reads.
	 *
	 * @param array<int, array<string, mixed>> $entries Normalized entries.
	 * @param callable(string): string         $rename  A field's name to its new one.
	 *
	 * @return array<int, array<string, mixed>>
	 * @since 1.0.0
	 */
	private static function rename( array $entries, callable $rename ): array {
		foreach ( $entries as $index => $entry ) {
			if ( isset( $entry[ self::ANY ] ) ) {
				$entries[ $index ][ self::ANY ] = array_map(
					static fn( array $group ): array => self::rename( $group, $rename ),
					$entry[ self::ANY ]
				);

				continue;
			}

			$entries[ $index ]['field'] = (string) $rename( (string) $entry['field'] );
		}

		return $entries;
	}

	/**
	 * Evaluate against a set of current values.
	 *
	 * Server-side evaluation matters because a hidden field must not be
	 * saved: the script hides it, but nothing stops a submission carrying it.
	 *
	 * @param array<string, mixed> $values Current values keyed by field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function are_met( array $values ): bool {
		return self::all_met( $this->conditions, $values );
	}

	/**
	 * Whether every entry of a list holds: a condition, or a group of
	 * alternatives with at least one group that holds.
	 *
	 * @param array<int, array<string, mixed>> $entries Normalized entries.
	 * @param array<string, mixed>             $values  Current values keyed by field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function all_met( array $entries, array $values ): bool {
		foreach ( $entries as $entry ) {
			if ( isset( $entry[ self::ANY ] ) ) {
				$one = false;

				foreach ( $entry[ self::ANY ] as $group ) {
					if ( self::all_met( $group, $values ) ) {
						$one = true;
						break;
					}
				}

				if ( ! $one ) {
					return false;
				}

				continue;
			}

			if ( ! self::is_met( $entry, $values[ $entry['field'] ] ?? null ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Evaluate a single condition.
	 *
	 * Comparisons are deliberately loose. A value that came off an HTML form
	 * is always a string, while config is written in PHP where `1` is an int:
	 * `'1' == 1` has to hold or a condition written the obvious way would
	 * never fire.
	 *
	 * @param array{field: string, operator: string, value: mixed} $condition The condition.
	 * @param mixed                                                $current   Current value.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function is_met( array $condition, mixed $current ): bool {
		$expected = $condition['value'];

		return match ( $condition['operator'] ) {
			'!=' => $current != $expected, // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- see docblock.
			'>' => (float) $current > (float) $expected,
			'>=' => (float) $current >= (float) $expected,
			'<' => (float) $current < (float) $expected,
			'<=' => (float) $current <= (float) $expected,
			'in' => in_array( $current, (array) $expected, false ), // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- see docblock.
			'not_in' => ! in_array( $current, (array) $expected, false ), // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- see docblock.
			'contains' => is_string( $current ) && '' !== (string) $expected && str_contains( $current, (string) $expected ),
			'not_contains' => ! is_string( $current ) || '' === (string) $expected || ! str_contains( $current, (string) $expected ),
			'empty' => empty( $current ),
			'not_empty' => ! empty( $current ),
			default => $current == $expected, // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- see docblock.
		};
	}
}
