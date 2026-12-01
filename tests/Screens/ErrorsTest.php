<?php
/**
 * Refused-field notice tests.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Screens;

use SugarCommerce\Fields\Screens\Errors;
use PHPUnit\Framework\TestCase;

/**
 * The notice above a form that refused a field is core's notice: the same
 * markup, and the same filters a plugin uses on every other one.
 */
final class ErrorsTest extends TestCase {

	/**
	 * No filters left over from another test.
	 */
	protected function setUp(): void {
		unset( $GLOBALS['fk_filters']['wp_admin_notice_args'], $GLOBALS['fk_filters']['wp_admin_notice_markup'] );
	}

	/**
	 * And none left for the next.
	 */
	protected function tearDown(): void {
		$this->setUp();
	}

	/**
	 * One error notice, inline, each message a paragraph of its own.
	 */
	public function test_the_notice_is_cores(): void {
		$this->assertSame(
			'<div class="notice notice-error inline"><p>Name is required.</p><p>Email &lt;b&gt; is not an address.</p></div>',
			Errors::notice(
				[
					'name'  => 'Name is required.',
					'email' => 'Email <b> is not an address.',
				]
			)
		);
	}

	/**
	 * A plugin that filters every admin notice reaches this one too.
	 */
	public function test_cores_notice_filters_reach_it(): void {
		add_filter(
			'wp_admin_notice_args',
			static function ( array $args ): array {
				$args['attributes']['role'] = 'alert';

				return $args;
			}
		);
		add_filter( 'wp_admin_notice_markup', static fn( string $markup ): string => '<!-- seen -->' . $markup );

		$this->assertSame(
			'<!-- seen --><div role="alert" class="notice notice-error inline"><p>Name is required.</p></div>',
			Errors::notice( [ 'name' => 'Name is required.' ] )
		);
	}

	/**
	 * Nothing refused, nothing said.
	 */
	public function test_no_errors_is_no_notice(): void {
		$this->assertSame( '', Errors::notice( [] ) );
	}
}
