<?php
/**
 * Raw HTML Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Layout;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Invokable;
use SugarCommerce\Fields\Types\AbstractLayoutType;

/**
 * Markup supplied by the consumer.
 *
 * Passed through wp_kses_post() rather than echoed raw: the content comes
 * from plugin code rather than a request, but a field type that prints
 * whatever it is handed is the kind of thing that later gets pointed at a
 * database value.
 *
 * @since 1.0.0
 */
final class HtmlType extends AbstractLayoutType {

	/**
	 * Render the markup.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$content = $field->get( 'html', $field->get( 'content', '' ) );

		// A Closure or a method, never a string: markup that happens to
		// name a function is markup.
		if ( Invokable::is( $content ) ) {
			$content = $content( $field );
		}

		return sprintf(
			'<div class="field-kit__html">%s</div>',
			wp_kses_post( (string) $content )
		);
	}

	/**
	 * The configuration keys this type reads.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge(
			parent::config_keys(),
			[ 'content', 'html' ]
		);
	}
}
