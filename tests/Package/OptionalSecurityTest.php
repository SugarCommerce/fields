<?php
/**
 * sugarcommerce/security is suggested, never required.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Package;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * A free plugin that only draws fields in wp-admin bundles this package and
 * everything it requires. Security brings a captcha, two-factor codes,
 * one-time codes and rate limits that plugin never uses, so a public form
 * asks for it by name (Build::sibling()) and goes without it when it is not
 * there: no `use` of it, no `Security\` class in a signature, and not in
 * `require`.
 */
final class OptionalSecurityTest extends TestCase {

	public function test_security_is_suggested_not_required(): void {
		$composer = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/composer.json' ), true );

		$this->assertArrayNotHasKey( 'sugarcommerce/security', $composer['require'] );
		$this->assertArrayHasKey( 'sugarcommerce/security', $composer['suggest'] );
		$this->assertArrayHasKey( 'sugarcommerce/media', $composer['require'], 'The SVG cleaner the icon sets print through.' );
	}

	public function test_no_source_file_names_a_security_class(): void {
		$found = [];
		$src   = dirname( __DIR__, 2 ) . '/src';

		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, RecursiveDirectoryIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}

			// Code only: a docblock may say where the protection comes from.
			foreach ( token_get_all( (string) file_get_contents( $file->getPathname() ) ) as $token ) {
				if ( is_array( $token ) && in_array( $token[0], [ T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ], true ) && str_contains( $token[1], 'SugarCommerce\\Security' ) ) {
					$found[] = substr( $file->getPathname(), strlen( $src ) + 1 ) . ': ' . $token[1];
				}
			}
		}

		$this->assertSame( [], $found );
	}
}
