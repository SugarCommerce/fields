<?php
/**
 * Invokable
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Support;

/**
 * Whether a configuration value is something to call, rather than a value.
 *
 * A Closure, a `[ $object_or_class, 'method' ]` pair or an object with
 * __invoke() is a callback somebody wrote on purpose. A string is not:
 * `'options' => 'date'` or `'html' => 'phpinfo'` is a word or some markup,
 * and is_callable() says yes to it whenever a function of that name happens
 * to exist -- so a value that came from a setting, a translation or the
 * database could run any function in PHP. A string is never called.
 *
 * @since 1.0.0
 */
final class Invokable {

	/**
	 * Whether a value is a callback to call.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is( mixed $value ): bool {
		return ! is_string( $value ) && is_callable( $value );
	}
}
