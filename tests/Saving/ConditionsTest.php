<?php
/**
 * Conditional logic tests.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Saving;

use SugarCommerce\Fields\Conditions;
use PHPUnit\Framework\TestCase;

/**
 * Conditions exist because the two predecessor libraries spelled and shaped
 * this differently, and because passing config straight through to the script
 * killed conditional logic on every settings screen with
 * "conditions.forEach is not a function" — the config was a map and the
 * script expected a list.
 */
final class ConditionsTest extends TestCase {

	/**
	 * The short map form is the one people write.
	 */
	public function test_short_map_form(): void {
		$conditions = Conditions::from( [ 'enabled' => 1 ] );

		$this->assertSame(
			[
				[
					'field' => 'enabled',
					'operator' => '=',
					'value' => 1,
				],
			],
			$conditions->to_array()
		);
	}

	/**
	 * An array on the right of the short form means "one of".
	 */
	public function test_short_map_with_an_array_becomes_in(): void {
		$conditions = Conditions::from( [ 'mode' => [ 'a', 'b' ] ] );

		$this->assertSame( 'in', $conditions->to_array()[0]['operator'] );
	}

	/**
	 * The long list form passes through.
	 */
	public function test_long_list_form(): void {
		$conditions = Conditions::from(
			[
				[
					'field' => 'count',
					'operator' => '>',
					'value' => 3,
				],
			]
		);

		$this->assertSame( '>', $conditions->to_array()[0]['operator'] );
	}

	/**
	 * A single long-form condition, not wrapped in a list.
	 */
	public function test_single_long_form(): void {
		$conditions = Conditions::from( [
			'field' => 'count',
			'operator' => '>=',
			'value' => 2,
		] );

		$this->assertCount( 1, $conditions->to_array() );
		$this->assertSame( 'count', $conditions->to_array()[0]['field'] );
	}

	/**
	 * Whatever went in, what comes out is a JSON array — never an object.
	 *
	 * This is the property that broke in production.
	 */
	public function test_output_is_always_a_json_list(): void {
		foreach (
			[
				[ 'a' => 1 ],
				[
					'a' => 1,
					'b' => 2,
				],
				[
					[
						'field' => 'a',
						'value' => 1,
					],
				],
				[
					'field' => 'a',
					'value' => 1,
				],
			] as $input
		) {
			$encoded = wp_json_encode( Conditions::from( $input )->to_array() );

			$this->assertStringStartsWith( '[', (string) $encoded, 'A JSON object has no forEach.' );
			$this->assertIsList( Conditions::from( $input )->to_array() );
		}
	}

	/**
	 * An unknown operator falls back to equality rather than being honoured.
	 */
	public function test_unknown_operator_falls_back(): void {
		$conditions = Conditions::from( [
			[
				'field' => 'a',
				'operator' => 'DROP TABLE',
				'value' => 1,
			],
		] );

		$this->assertSame( '=', $conditions->to_array()[0]['operator'] );
	}

	/**
	 * Comparison is loose, because a form value is a string and config is PHP.
	 */
	public function test_comparison_is_loose_between_string_and_int(): void {
		$this->assertTrue( Conditions::from( [ 'a' => 1 ] )->are_met( [ 'a' => '1' ] ) );
		$this->assertTrue( Conditions::from( [ 'a' => '1' ] )->are_met( [ 'a' => 1 ] ) );
		$this->assertFalse( Conditions::from( [ 'a' => 1 ] )->are_met( [ 'a' => '0' ] ) );
	}

	/**
	 * Every operator behaves.
	 */
	public function test_operators(): void {
		$cases = [
			[ '!=', 2, 1, true ],
			[ '>', 1, 2, true ],
			[ '>=', 2, 2, true ],
			[ '<', 2, 1, true ],
			[ '<=', 2, 2, true ],
			[ 'in', [ 'a', 'b' ], 'b', true ],
			[ 'not_in', [ 'a', 'b' ], 'c', true ],
			[ 'contains', 'ell', 'hello', true ],
			[ 'not_contains', 'zzz', 'hello', true ],
			[ 'empty', '', '', true ],
			[ 'not_empty', '', 'x', true ],
			[ '>', 5, 2, false ],
			[ 'in', [ 'a' ], 'z', false ],
		];

		foreach ( $cases as [ $operator, $expected, $current, $want ] ) {
			$conditions = Conditions::from( [
				[
					'field' => 'f',
					'operator' => $operator,
					'value' => $expected,
				],
			] );

			$this->assertSame(
				$want,
				$conditions->are_met( [ 'f' => $current ] ),
				sprintf( 'operator %s with current %s', $operator, var_export( $current, true ) )
			);
		}
	}

	/**
	 * Every condition must hold, not just one.
	 */
	public function test_conditions_are_combined_with_and(): void {
		$conditions = Conditions::from( [
			'a' => 1,
			'b' => 2,
		] );

		$this->assertTrue( $conditions->are_met( [
			'a' => 1,
			'b' => 2,
		] ) );
		$this->assertFalse( $conditions->are_met( [
			'a' => 1,
			'b' => 9,
		] ) );
	}

	/**
	 * No conditions means nothing to hide.
	 */
	public function test_empty_conditions(): void {
		$conditions = Conditions::from( [] );

		$this->assertTrue( $conditions->is_empty() );
		$this->assertTrue( $conditions->are_met( [] ) );
	}

	/**
	 * The case `any` exists for: a field shown for Turnstile or hCaptcha, or
	 * for reCAPTCHA unless it is v3 -- where the version keeps its value
	 * while another service is chosen, so a plain `!= v3` beside the rest
	 * would hide the field from Turnstile whenever the version left behind
	 * is v3.
	 *
	 * @return array<string, mixed>
	 */
	private static function colours(): array {
		return [
			'any' => [
				[ 'service' => [ 'turnstile', 'hcaptcha' ] ],
				[
					'service' => 'recaptcha',
					[
						'field' => 'version',
						'operator' => '!=',
						'value' => 'v3',
					],
				],
			],
		];
	}

	/**
	 * Groups are alternatives, the conditions within one all hold.
	 */
	public function test_any_holds_when_one_group_holds_whole(): void {
		$conditions = Conditions::from( self::colours() );

		$this->assertTrue( $conditions->are_met( [
			'service' => 'turnstile',
			'version' => 'v3',
		] ), 'The version left behind does not hide it.' );
		$this->assertTrue( $conditions->are_met( [ 'service' => 'hcaptcha' ] ) );
		$this->assertTrue( $conditions->are_met( [
			'service' => 'recaptcha',
			'version' => 'v2_checkbox',
		] ) );
		$this->assertFalse( $conditions->are_met( [
			'service' => 'recaptcha',
			'version' => 'v3',
		] ) );
		$this->assertFalse( $conditions->are_met( [
			'service' => 'off',
			'version' => 'v2_checkbox',
		] ) );
		$this->assertFalse( $conditions->are_met( [] ) );
	}

	/**
	 * Normalized, a group is one entry of the list, and each of its groups a
	 * list in the same shape: the script gets a JSON array, as always.
	 */
	public function test_any_is_one_entry_of_the_list(): void {
		$conditions = Conditions::from( self::colours() )->to_array();

		$this->assertSame(
			[
				[
					'any' => [
						[
							[
								'field' => 'service',
								'operator' => 'in',
								'value' => [ 'turnstile', 'hcaptcha' ],
							],
						],
						[
							[
								'field' => 'service',
								'operator' => '=',
								'value' => 'recaptcha',
							],
							[
								'field' => 'version',
								'operator' => '!=',
								'value' => 'v3',
							],
						],
					],
				],
			],
			$conditions
		);
		$this->assertStringStartsWith( '[{"any":[[{', (string) wp_json_encode( $conditions ) );
	}

	/**
	 * What to_array() gives is read back as the same conditions -- the block
	 * editor's panel and the settings page normalise twice.
	 */
	public function test_any_reads_back_from_its_own_output(): void {
		$once  = Conditions::from( [ 'enabled' => 1 ] + self::colours() )->to_array();
		$twice = Conditions::from( $once )->to_array();

		$this->assertSame( $once, $twice );
	}

	/**
	 * An `any` sits beside other conditions -- in a short map or in a long
	 * list -- and they all have to hold as well.
	 */
	public function test_any_is_and_with_the_rest(): void {
		foreach ( [
			[ 'enabled' => 1 ] + self::colours(),
			[
				[
					'field' => 'enabled',
					'value' => 1,
				],
				self::colours(),
			],
		] as $config ) {
			$conditions = Conditions::from( $config );

			$this->assertTrue( $conditions->are_met( [
				'enabled' => '1',
				'service' => 'hcaptcha',
			] ) );
			$this->assertFalse( $conditions->are_met( [
				'enabled' => '0',
				'service' => 'hcaptcha',
			] ) );
			$this->assertFalse( $conditions->are_met( [
				'enabled' => '1',
				'service' => 'recaptcha',
				'version' => 'v3',
			] ) );
		}
	}

	/**
	 * A group is any accepted shape, an `any` of its own included.
	 */
	public function test_groups_take_every_shape_and_nest(): void {
		$conditions = Conditions::from(
			[
				'any' => [
					[
						'field' => 'a',
						'operator' => '>',
						'value' => 5,
					],
					[
						[
							'field' => 'b',
							'operator' => 'not_empty',
						],
					],
					[ 'any' => [ [ 'c' => 1 ], [ 'd' => 1 ] ] ],
				],
			]
		);

		$this->assertTrue( $conditions->are_met( [ 'a' => '6' ] ) );
		$this->assertTrue( $conditions->are_met( [ 'b' => 'x' ] ) );
		$this->assertTrue( $conditions->are_met( [ 'd' => '1' ] ) );
		$this->assertFalse( $conditions->are_met( [
			'a' => '5',
			'c' => '0',
		] ) );
		$this->assertSame( [ 'a', 'b', 'c', 'd' ], $conditions->fields() );
	}

	/**
	 * A group with nothing in it is left out, and an `any` with nothing
	 * left is dropped like an empty show_when.
	 */
	public function test_empty_groups_are_left_out(): void {
		$this->assertTrue( Conditions::from( [ 'any' => [ [], [ 'field' => '' ] ] ] )->is_empty() );
		$this->assertSame(
			[
				[
					'any' => [
						[
							[
								'field' => 'a',
								'operator' => '=',
								'value' => 1,
							],
						],
					],
				],
			],
			Conditions::from( [ 'any' => [ [], [ 'a' => 1 ] ] ] )->to_array()
		);
	}

	/**
	 * `any` is a group only when it holds a list of lists: an existing field
	 * called "any", compared the short way, is still that field.
	 */
	public function test_a_field_named_any_is_still_a_field(): void {
		$this->assertSame( [
			[
				'field' => 'any',
				'operator' => '=',
				'value' => 1,
			],
		], Conditions::from( [ 'any' => 1 ] )->to_array() );
		$this->assertSame( 'in', Conditions::from( [ 'any' => [ 'a', 'b' ] ] )->to_array()[0]['operator'] );
		$this->assertSame( [ 'any' ], Conditions::from( [ 'any' => [ 'a', 'b' ] ] )->fields() );
	}

	/**
	 * fields() names every field read, in groups too, once each.
	 */
	public function test_fields_names_every_field_once(): void {
		$this->assertSame( [ 'enabled', 'service', 'version' ], Conditions::from( [
			'enabled' => 1,
			'service' => 'x',
		] + self::colours() )->fields() );
		$this->assertSame( [], Conditions::from( [] )->fields() );
	}
}
