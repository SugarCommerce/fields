<?php
/**
 * Option Context
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Context;

use SugarCommerce\Fields\Contracts\Context;
use SugarCommerce\Fields\Contracts\Flushable;
use SugarCommerce\Fields\Field;

/**
 * Fields stored together in one option, as a settings page does.
 *
 * Unlike the meta API, update_option() does not unslash what it is given, so
 * values are written exactly as sanitized. The whole set is read once and
 * written once rather than per field: a settings page writing twenty options
 * separately is twenty autoloaded rows and twenty cache invalidations.
 *
 * @since 1.0.0
 */
final class OptionContext implements Context, Flushable {

	/**
	 * The option name every field lives under.
	 *
	 * @var string
	 */
	private string $option;

	/**
	 * Pending writes, flushed by save().
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $pending = null;

	/**
	 * The stored string last decoded, and what it decoded to.
	 *
	 * @var array{0: string, 1: array<string, mixed>}|null
	 */
	private ?array $decoded = null;

	/**
	 * Store a settings page's values in one option.
	 *
	 * @param string $option The option name.
	 *
	 * @since 1.0.0
	 */
	public function __construct( string $option ) {
		$this->option = $option;
	}

	/**
	 * Read a field's stored value.
	 *
	 * The object id is unused: a settings page has one set of values.
	 *
	 * @param int|string $object_id Ignored.
	 * @param Field      $field     The field.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	#[\Override]
	public function read( int|string $object_id, Field $field ): mixed {
		$values = $this->values();

		return $values[ $field->key() ] ?? null;
	}

	/**
	 * Stage a field's sanitized value.
	 *
	 * @param int|string $object_id Ignored.
	 * @param Field      $field     The field.
	 * @param mixed      $value     Sanitized, unslashed value.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	#[\Override]
	public function write( int|string $object_id, Field $field, mixed $value ): void {
		$this->stage();

		$this->pending[ $field->key() ] = $value;
	}

	/**
	 * Stage a field's removal.
	 *
	 * @param int|string $object_id Ignored.
	 * @param Field      $field     The field.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	#[\Override]
	public function delete( int|string $object_id, Field $field ): void {
		$this->stage();

		unset( $this->pending[ $field->key() ] );
	}

	/**
	 * Write the staged values.
	 *
	 * Called by the field set once every field has been handled, so the
	 * option is written once whatever the page holds.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	#[\Override]
	public function save(): void {
		if ( null === $this->pending ) {
			return;
		}

		// Not slashed: update_option() stores what it is given, unlike the
		// meta API, which unslashes first.
		update_option( $this->option, $this->pending );

		$this->pending = null;
	}

	/**
	 * The current values.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public function values(): array {
		if ( null !== $this->pending ) {
			return $this->pending;
		}

		// Every field read reads the set: a settings page's fifty, a shop's
		// pages two thousand. An autoloaded option is held as the string it
		// is stored as, and get_option() decodes it again for each; the
		// same string is decoded once. Not while anything filters what the
		// option reads, which get_option() would apply.
		$raw = $this->autoloaded();

		if ( null !== $raw ) {
			if ( null === $this->decoded || $raw !== $this->decoded[0] ) {
				$stored        = maybe_unserialize( $raw );
				$this->decoded = [ $raw, is_array( $stored ) ? $stored : [] ];
			}

			return $this->decoded[1];
		}

		$stored = get_option( $this->option, [] );

		return is_array( $stored ) ? $stored : [];
	}

	/**
	 * The option as it is stored, from the options every request loads;
	 * null when it is not among them, or something filters its reading.
	 *
	 * @return string|null
	 */
	private function autoloaded(): ?string {
		if ( ! function_exists( 'wp_load_alloptions' ) || ! function_exists( 'has_filter' ) || ( function_exists( 'wp_installing' ) && wp_installing() ) ) {
			return null;
		}

		foreach ( [ 'pre_option_' . $this->option, 'pre_option', 'option_' . $this->option ] as $hook ) {
			if ( has_filter( $hook ) ) {
				return null;
			}
		}

		$all = wp_load_alloptions();

		return isset( $all[ $this->option ] ) && is_string( $all[ $this->option ] ) ? $all[ $this->option ] : null;
	}

	/**
	 * Begin staging from the stored values.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function stage(): void {
		if ( null === $this->pending ) {
			$this->pending = $this->values();
		}
	}
}
