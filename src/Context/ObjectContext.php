<?php
/**
 * Object Storage Context
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Context;

use SugarCommerce\Fields\Contracts\Context;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Resolve;

/**
 * A set of fields read straight off an object.
 *
 * The shape a record-editing screen actually has: something hands you a row —
 * a BerlinDB object, a WP_Post, a plain stdClass out of $wpdb — and each
 * field's value is on it somewhere. Not in meta, not in an option; on the
 * object.
 *
 * "Somewhere" is the point. The same value might be a public property, a
 * getter, or a magic one, and which of those it is depends on whose object it
 * is. Resolve does the looking; see it for the order and why.
 *
 * Writes collect rather than persist. An object of someone else's is not
 * something to set properties on — the setter might be a getter's opposite,
 * might not exist, might have side effects — so what the field set produced
 * is gathered here and handed back through values() for the caller's own save
 * to deal with. That is also what makes this safe to use for a form that may
 * be cancelled.
 *
 * @since 1.0.0
 */
final class ObjectContext implements Context {

	/**
	 * The object being read.
	 *
	 * @var object|null
	 */
	private ?object $subject;

	/**
	 * What the field set wrote.
	 *
	 * @var array<string, mixed>
	 */
	private array $written = [];

	/**
	 * Read values off an object, or none for a new record.
	 *
	 * @param object|null $subject The object to read from, or null for a new
	 *                             record, where every field takes its default.
	 *
	 * @since 1.0.0
	 */
	public function __construct( ?object $subject = null ) {
		$this->subject = $subject;
	}

	/**
	 * Read one field's value off the object.
	 *
	 * @param int|string $object_id Unused: the object is the subject.
	 * @param Field      $field     The field.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	#[\Override]
	public function read( int|string $object_id, Field $field ): mixed {
		$key = $this->key( $field );

		// What was written this request wins, so a re-render after a failed
		// save shows what the person typed rather than what is stored.
		if ( array_key_exists( $key, $this->written ) ) {
			return $this->written[ $key ];
		}

		return Resolve::value( $this->subject, $key );
	}

	/**
	 * Collect a value rather than setting it on the object.
	 *
	 * @param int|string $object_id Unused.
	 * @param Field      $field     The field.
	 * @param mixed      $value     Sanitized value.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	#[\Override]
	public function write( int|string $object_id, Field $field, mixed $value ): void {
		$this->written[ $this->key( $field ) ] = $value;
	}

	/**
	 * Record that a field was cleared.
	 *
	 * Null rather than forgotten, which is the difference between a
	 * collecting context and a store. A store deletes an empty value because
	 * an empty row is worth nothing; a caller about to write a record needs
	 * to be told the field was emptied, or the old value survives a save that
	 * was meant to clear it.
	 *
	 * @param int|string $object_id Unused.
	 * @param Field      $field     The field.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	#[\Override]
	public function delete( int|string $object_id, Field $field ): void {
		$this->written[ $this->key( $field ) ] = null;
	}

	/**
	 * Everything the field set wrote.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public function values(): array {
		return $this->written;
	}

	/**
	 * The object being read.
	 *
	 * @return object|null
	 * @since 1.0.0
	 */
	public function subject(): ?object {
		return $this->subject;
	}

	/**
	 * Which name to look for on the object.
	 *
	 * A field may store under a different name than it is keyed by — a
	 * `meta_key` on a metabox, a column name on a row — and the object knows
	 * it by the stored one.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private function key( Field $field ): string {
		return (string) $field->get( 'meta_key', $field->key() );
	}
}
