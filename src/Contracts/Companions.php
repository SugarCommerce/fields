<?php
/**
 * Companions Contract
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Contracts;

use SugarCommerce\Fields\Field;

/**
 * A type that stores something beside its own value, under a key of its own.
 *
 * An image with the size it is drawn at: the image is an attachment id that
 * other code reads as one, so the size cannot ride inside it. It is a value
 * in the same store, next to it, and a field set reads it back for the
 * control and writes it with everything else.
 *
 * What a field set does with one:
 *
 * - Drawing the field, it reads each key from its store and hands the values
 *   to the field as `companions`, by key.
 * - Saving, it writes each key that the submission carries, cleaned by
 *   companion_value(). A key the submission does not carry is left as it is:
 *   a write that is not about this field has no opinion on it.
 *
 * @since 1.0.0
 */
interface Companions {

	/**
	 * The keys stored beside the field's own.
	 *
	 * @param Field $field The field.
	 *
	 * @return string[] Empty when the field, as configured, stores nothing
	 *                  more.
	 * @since 1.0.0
	 */
	public function companion_keys( Field $field ): array;

	/**
	 * One companion's value, from what was submitted.
	 *
	 * @param Field  $field The field.
	 * @param string $key   Which companion.
	 * @param mixed  $raw   What was submitted under it, unslashed.
	 *
	 * @return mixed What to store; empty to remove it.
	 * @since 1.0.0
	 */
	public function companion_value( Field $field, string $key, mixed $raw ): mixed;
}
