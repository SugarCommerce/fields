<?php
/**
 * Rows Field Type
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
 * A short list of things, a framed row each: a name in bold on the left and
 * a quiet line about it on the right -- the devices an app is connected on,
 * the rules that stopped somebody most recently. On a phone the line goes
 * under the name.
 *
 * `rows` is a list (or a Closure or a method returning one, asked when the
 * field is drawn): each a `title` and a `meta`, both text and escaped here,
 * or `meta_html` for markup the caller escaped (a date with its exact time
 * on hover). `heading` is a small label over the list. A row with no title
 * is left out, and a list with no rows draws nothing. RowsType::list() is
 * the same list as markup, for a card a plugin draws itself.
 *
 * @since 1.0.0
 */
final class RowsType extends AbstractLayoutType {

	/**
	 * Draw the rows.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$rows = $field->get( 'rows', [] );

		// A Closure or a method, never a string.
		if ( Invokable::is( $rows ) ) {
			$rows = $rows( $field );
		}

		return self::list( is_array( $rows ) ? $rows : [], (string) $field->get( 'heading', '' ) );
	}

	/**
	 * The list, as markup.
	 *
	 * @param array<int, array<string, mixed>> $rows    Each a `title`, and a `meta` or a `meta_html`.
	 * @param string                           $heading A small label over the list.
	 *
	 * @return string Safe markup; '' with no rows.
	 * @since 1.0.0
	 */
	public static function list( array $rows, string $heading = '' ): string {
		$items = '';

		foreach ( $rows as $row ) {
			$title = is_array( $row ) && is_scalar( $row['title'] ?? null ) ? trim( (string) $row['title'] ) : '';

			if ( '' === $title ) {
				continue;
			}

			$meta = isset( $row['meta_html'] ) ? (string) $row['meta_html'] : esc_html( is_scalar( $row['meta'] ?? null ) ? (string) $row['meta'] : '' );

			$items .= sprintf(
				'<li><span class="field-kit__rows-title">%1$s</span><span class="field-kit__rows-meta">%2$s</span></li>',
				esc_html( $title ),
				$meta
			);
		}

		if ( '' === $items ) {
			return '';
		}

		return ( '' === $heading ? '' : '<p class="field-kit__rows-heading">' . esc_html( $heading ) . '</p>' )
			. '<ul class="field-kit__rows" role="list">' . $items . '</ul>';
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
			[ 'rows', 'heading' ]
		);
	}
}
