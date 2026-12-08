<?php
/**
 * Preview Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Layout;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Contracts\Lookup;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\Invokable;
use SugarCommerce\Fields\Types\AbstractLayoutType;
use SugarCommerce\Fields\Utils\Runtime;
use WP_Error;

/**
 * What the server makes of what is being typed, drawn as it is typed: the
 * text a statement will show for the name in the box, how each line of a
 * list of rules will be read, whether a review will count as a verified
 * purchase. The answer is always the server's -- the same code the save
 * runs -- never a second idea of it in a script.
 *
 * `watch` names the controls it follows (by `name`, or the end of one in
 * brackets: `statement_name` is `settings[statement_name]` too), anywhere
 * in the same form or panel. A moment after typing stops (`wait`
 * milliseconds; a choice or a switch asks at once), their values go to
 * `callback( array $values )` on the server, which answers with markup --
 * built and escaped by the caller, printed as it is -- or a WP_Error, which
 * leaves the preview as it was. Only the latest answer is drawn. `html` is
 * what shows before anything is typed (a string, or a Closure asked as the
 * field is drawn). Asking needs `lookup_capability` (editors by default).
 *
 * It stores nothing, and is read like a field, under its label. Without
 * the script the first preview stays as drawn.
 *
 * @since 1.0.0
 */
final class PreviewType extends AbstractLayoutType implements Lookup {

	/**
	 * How long typing pauses before it asks, unless the field says.
	 *
	 * @since 1.0.0
	 */
	public const int WAIT = 300;

	/**
	 * Draw the preview, with what it follows for its script.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$html  = $field->get( 'html', '' );
		$html  = Invokable::is( $html ) ? (string) $html( $field ) : ( is_string( $html ) ? $html : '' );
		$watch = array_values( array_filter( array_map( 'strval', (array) $field->get( 'watch', [] ) ) ) );

		return sprintf(
			'<div id="%6$s" class="field-kit__preview"%1$s data-preview-watch="%2$s" data-preview-wait="%3$d" aria-live="polite"%5$s>%4$s</div>',
			// Asked only with something to answer it.
			$field->has( 'callback' ) && $field->has( 'lookup_name' ) ? ' data-preview="' . esc_attr( (string) $field->get( 'lookup_name' ) ) . '"' : '',
			esc_attr( (string) wp_json_encode( $watch ) ),
			max( 0, (int) $field->get( 'wait', self::WAIT ) ),
			$html,
			// This build's: its script drives only what it stamped.
			Runtime::stamp(),
			esc_attr( $field->input_id() )
		);
	}

	/**
	 * A preview is read like a field: under its label, as a value is.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function spans_row(): bool {
		return false;
	}

	/**
	 * Its label is drawn over it, pointing at the preview, as a field's is.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function is_self_labelling(): bool {
		return false;
	}

	/**
	 * What the preview's script asks: the field's callback, with the
	 * values it follows.
	 *
	 * @param array<string, mixed> $config The field's configuration.
	 *
	 * @return callable|null
	 * @since 1.0.0
	 */
	#[\Override]
	public function lookup_handler( array $config ): ?callable {
		$callback = $config['callback'] ?? null;

		if ( ! is_callable( $callback ) || is_string( $callback ) ) {
			return null;
		}

		$watch = array_values( array_filter( array_map( 'strval', (array) ( $config['watch'] ?? [] ) ) ) );

		return static function ( mixed $values ) use ( $callback, $watch ): array|WP_Error {
			$given = [];

			// Only what it follows, each as text, and every one of them.
			foreach ( $watch as $name ) {
				$value          = is_array( $values ) ? ( $values[ $name ] ?? '' ) : '';
				$given[ $name ] = is_scalar( $value ) ? (string) $value : '';
			}

			$html = $callback( $given );

			return is_wp_error( $html ) ? $html : [ 'html' => (string) $html ];
		};
	}

	/**
	 * Who may ask: editors, unless the field says otherwise.
	 *
	 * @param array<string, mixed> $config The field's configuration.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function lookup_capability( array $config ): string {
		return (string) ( $config['lookup_capability'] ?? 'edit_posts' );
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
			[ 'watch', 'callback', 'html', 'wait', 'lookup_capability', 'lookup_name' ]
		);
	}
}
