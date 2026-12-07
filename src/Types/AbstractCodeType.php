<?php
/**
 * Code Select Base
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.2.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\Choice\SelectType;

/**
 * A select whose values are ISO codes.
 *
 * A code is the same code whatever case it arrives in: "gb" from a query
 * string, "Gbp" from an import, "GB" from the form. The option list is the
 * allow-list, and it is keyed the way the standards write the codes, in
 * upper case -- so a value is raised to match before it is checked, rather
 * than rejected for its case and stored as nothing.
 *
 * @since 1.0.0
 */
abstract class AbstractCodeType extends SelectType {

	/**
	 * Coerce a submitted value, upper-cased first.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): mixed {
		return parent::sanitize( $this->uppercase( $value ), $field );
	}

	/**
	 * Upper-case a value, or each value of a list.
	 *
	 * Only what is a string. Anything else is left for the parent to refuse
	 * in its own way.
	 *
	 * @param mixed $value Raw submitted value.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	private function uppercase( mixed $value ): mixed {
		if ( is_array( $value ) ) {
			return array_map( fn( mixed $one ): mixed => $this->uppercase( $one ), $value );
		}

		return is_string( $value ) ? strtoupper( trim( $value ) ) : $value;
	}

	/**
	 * Searchable, unless told not to be.
	 *
	 * Two hundred and fifty countries or a hundred and seventy currencies
	 * in a plain select is a scroll nobody finishes. The combobox the kit
	 * already draws for an enhanced select types to filter, which is how a
	 * list this long is meant to be picked from.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	protected function uses_enhanced_ui( Field $field ): bool {
		return (bool) $field->get( 'enhanced', true );
	}

	/**
	 * The configuration keys this type reads.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge( parent::config_keys(), [ 'enhanced' ] );
	}
}
