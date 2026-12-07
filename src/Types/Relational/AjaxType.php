<?php
/**
 * Custom AJAX Relational Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Relational;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Search\CallbackSource;
use SugarCommerce\Fields\Types\AbstractRelationalType;

/**
 * A searchable field backed by the consumer's own callback.
 *
 * The callback is named in the field config and invoked server-side by the
 * search endpoint; it is never referenced from the page. Its results are also
 * what resolves the current selection's labels, so a stored value shows its
 * name rather than a bare id.
 *
 * @since 1.0.0
 */
final class AjaxType extends AbstractRelationalType {

	/**
	 * The search source.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function source(): string {
		return 'callback';
	}

	/**
	 * The source this field actually searches.
	 *
	 * Set by the field set when it registered the callback, so the name in
	 * the page corresponds to something real. Without it the field asked for
	 * a source called "callback" that nothing had ever registered, and every
	 * search came back empty.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function source_for( Field $field ): string {
		return (string) $field->get( 'search_source', $this->source() );
	}

	/**
	 * Resolve labels through the configured callback.
	 *
	 * A `label_callback` is preferred when supplied, since resolving a known
	 * set of ids is usually a different query from searching for them.
	 *
	 * @param array<int, int|string> $ids Selected ids.
	 * @param Field $field The field.
	 *
	 * @return array<string, string>
	 * @since 1.0.0
	 */
	#[\Override]
	protected function resolve_labels( array $ids, Field $field ): array {
		if ( [] === $ids ) {
			return [];
		}

		$callback = $field->get( 'label_callback', $field->get( 'search_callback' ) );

		if ( ! is_callable( $callback ) ) {
			return array_combine(
				array_map( 'strval', $ids ),
				array_map( 'strval', $ids )
			);
		}

		// The same third argument the search endpoint sends, so a callback
		// has one signature whichever way it is reached. It used to get the
		// Field here and an array there, and one typed for either threw on
		// the other path.
		$labels  = [];
		$results = $callback( '', $ids, $this->search_args( $field ) );

		foreach ( (array) $results as $result ) {
			if ( ! is_array( $result ) ) {
				continue;
			}

			CallbackSource::warn_about_label_key( $result );

			$id = (string) ( $result['id'] ?? '' );

			if ( '' !== $id && in_array( $id, array_map( 'strval', $ids ), true ) ) {
				$labels[ $id ] = (string) ( $result['text'] ?? $id );
			}
		}

		return $labels;
	}

	/**
	 * The stored selection as its own search answered it: an id the
	 * callback chose, which need not be a number.
	 *
	 * Kept as text, the same as sanitize() stores it. Read as integers, a
	 * value like `small` became 0 and was dropped, so a saved choice opened
	 * as nothing selected and the next save emptied it.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<int, string>
	 * @since 1.6.0
	 */
	#[\Override]
	protected function selected_ids( Field $field ): array {
		$values = array_map( 'strval', array_filter( (array) $this->selected_values( $field ), 'is_scalar' ) );

		return array_values( array_filter( $values, static fn( string $value ): bool => '' !== $value ) );
	}

	/**
	 * The stored value is not necessarily an id.
	 *
	 * A custom source can key on a slug or an external reference, so the
	 * value is kept as text rather than forced through absint().
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return string|string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): string|array {
		if ( $this->is_multiple( $field ) ) {
			$values = array_map( 'sanitize_text_field', array_filter( (array) $value, 'is_scalar' ) );

			return $this->apply_max( array_values( array_filter( $values ) ), $field );
		}

		$value = is_array( $value ) ? reset( $value ) : $value;

		return sanitize_text_field( $this->scalar( $value ) );
	}

	/**
	 * The configuration keys this type reads.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		// 'search_callback' is already declared by AbstractRelationalType.
		return array_merge(
			parent::config_keys(),
			[ 'label_callback', 'search_source' ]
		);
	}

	/**
	 * Offered only when the field gave a way to make an item.
	 *
	 * `'create' => [ 'callback' => ..., 'noun' => 'size' ]`. The callback is
	 * registered server-side with the search's, so it never reaches the page;
	 * without one there is nothing the route could do with the request.
	 *
	 * @param Field $field The field.
	 *
	 * @return bool
	 * @since 1.7.0
	 */
	#[\Override]
	protected function creates( Field $field ): bool {
		return parent::creates( $field ) && is_callable( $this->create_options( $field )['callback'] ?? null );
	}
}
