<?php
/**
 * Facts Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Layout;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\Icons\Icons;
use SugarCommerce\Fields\Support\Invokable;
use SugarCommerce\Fields\Types\AbstractLayoutType;

/**
 * How something works, as short facts to scan rather than paragraphs to
 * read: "How Mollie works here" on a payment gateway's settings page.
 *
 * `sections` is a list (or a Closure or a method returning one, asked when
 * the field is drawn, so what it says can be read live): each a small
 * heading (`title`) over `rows`. A row is an `icon` (a `set:name` value), a
 * short `title` in bold, one plain sentence of `text`, and optionally a
 * `link` (`url`, `label`, `external` for a new tab), `chips` (a short list
 * -- payment methods, currencies -- drawn as pills) folded behind a "Show
 * all" when `fold` is set (true, or the words for the disclosure), and a
 * `tone` (info, success, warning, error) that makes it a callout tinted in
 * the admin's notice colours, for something the reader has to act on.
 *
 * Everything is text: escaped here, never markup. A section with no rows,
 * and a row with nothing to say, are left out.
 *
 * @since 1.8.0
 */
final class FactsType extends AbstractLayoutType {

	/**
	 * The tones a row can be a callout in, and the class each is drawn with.
	 *
	 * @var array<string, string>
	 */
	public const array TONES = [
		'info'    => 'field-kit__fact--info',
		'success' => 'field-kit__fact--success',
		'warning' => 'field-kit__fact--warning',
		'error'   => 'field-kit__fact--error',
	];

	/**
	 * Draw the facts.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$sections = $field->get( 'sections', [] );

		// A Closure or a method, never a string.
		if ( Invokable::is( $sections ) ) {
			$sections = $sections( $field );
		}

		$drawn = '';

		foreach ( is_array( $sections ) ? $sections : [] as $section ) {
			$drawn .= is_array( $section ) ? self::section( $section ) : '';
		}

		return '' === $drawn ? '' : '<div class="field-kit__facts">' . $drawn . '</div>';
	}

	/**
	 * One section: its heading and its rows.
	 *
	 * @param array<string, mixed> $section The section.
	 *
	 * @return string Safe markup; '' when it has no rows.
	 * @since 1.0.0
	 */
	public static function section( array $section ): string {
		$rows = '';

		foreach ( is_array( $section['rows'] ?? null ) ? $section['rows'] : [] as $row ) {
			$rows .= is_array( $row ) ? self::row( $row ) : '';
		}

		if ( '' === $rows ) {
			return '';
		}

		$title = self::text( $section['title'] ?? '' );

		return sprintf(
			'<section class="field-kit__facts-section">%s<ul class="field-kit__facts-rows" role="list">%s</ul></section>',
			'' === $title ? '' : '<h3 class="field-kit__facts-heading">' . esc_html( $title ) . '</h3>',
			$rows
		);
	}

	/**
	 * One row.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string Safe markup; '' when it says nothing.
	 * @since 1.0.0
	 */
	public static function row( array $row ): string {
		$title = self::text( $row['title'] ?? '' );
		$text  = self::text( $row['text'] ?? '' );
		$link  = self::link( $row['link'] ?? null );
		$chips = self::chips( $row['chips'] ?? [], $row['fold'] ?? false );

		if ( '' === $title && '' === $text && '' === $link && '' === $chips ) {
			return '';
		}

		$tone  = (string) ( $row['tone'] ?? '' );
		$tone  = isset( self::TONES[ $tone ] ) ? $tone : '';
		$icon  = Icons::render( $row['icon'] ?? '', [ 'size' => 18 ] );
		$icon  = '' === $icon && '' !== $tone ? Glyphs::get( $tone, [ 'size' => 18 ] ) : $icon;
		$class = 'field-kit__fact'
			. ( '' === $icon ? ' field-kit__fact--plain' : '' )
			. ( '' === $tone ? '' : ' field-kit__fact--callout ' . self::TONES[ $tone ] );

		$words = [
			'info'    => __( 'Note:', 'sugarcommerce' ),
			'success' => __( 'Done:', 'sugarcommerce' ),
			'warning' => __( 'Warning:', 'sugarcommerce' ),
			'error'   => __( 'Problem:', 'sugarcommerce' ),
		];

		$said = trim( ( '' === $text ? '' : esc_html( $text ) ) . ' ' . $link );

		return sprintf(
			'<li class="%1$s">%2$s<div class="field-kit__fact-body">%3$s%4$s%5$s</div></li>',
			esc_attr( $class ),
			'' === $icon && '' === $tone
				? ''
				: sprintf(
					'<span class="field-kit__fact-icon">%s%s</span>',
					$icon,
					'' === $tone ? '' : '<span class="screen-reader-text">' . esc_html( $words[ $tone ] ) . ' </span>'
				),
			'' === $title ? '' : '<strong class="field-kit__fact-title">' . esc_html( $title ) . '</strong>',
			'' === $said ? '' : '<p class="field-kit__fact-text">' . $said . '</p>',
			$chips
		);
	}

	/**
	 * A row's link.
	 *
	 * @param mixed $link `url`, `label`, `external`.
	 *
	 * @return string Safe markup; '' without a URL and a label.
	 * @since 1.0.0
	 */
	private static function link( mixed $link ): string {
		if ( ! is_array( $link ) ) {
			return '';
		}

		$url    = self::text( $link['url'] ?? '' );
		$label  = self::text( $link['label'] ?? '' );
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );

		// A page, here or elsewhere: nothing that runs.
		$url = '' === $scheme || in_array( $scheme, [ 'http', 'https' ], true ) ? esc_url( $url ) : '';

		if ( '' === $url || '' === $label ) {
			return '';
		}

		return empty( $link['external'] )
			? sprintf( '<a class="field-kit__fact-link" href="%s">%s</a>', $url, esc_html( $label ) )
			: sprintf(
				'<a class="field-kit__fact-link" href="%s" target="_blank" rel="noopener noreferrer">%s<span class="screen-reader-text"> %s</span></a>',
				$url,
				esc_html( $label ),
				esc_html__( '(opens in a new tab)', 'sugarcommerce' )
			);
	}

	/**
	 * A row's chips, folded behind a disclosure when asked.
	 *
	 * @param mixed $chips A list of short words.
	 * @param mixed $fold  True for "Show all", or the words to show; false
	 *                     to show them as they are.
	 *
	 * @return string Safe markup; '' for none.
	 * @since 1.0.0
	 */
	private static function chips( mixed $chips, mixed $fold ): string {
		$items = '';

		foreach ( is_array( $chips ) ? $chips : [] as $chip ) {
			$chip   = self::text( $chip );
			$items .= '' === $chip ? '' : '<li class="field-kit__chip">' . esc_html( $chip ) . '</li>';
		}

		if ( '' === $items ) {
			return '';
		}

		$list = '<ul class="field-kit__chips" role="list">' . $items . '</ul>';

		if ( empty( $fold ) ) {
			return $list;
		}

		$summary = is_string( $fold ) && '' !== trim( $fold ) ? trim( $fold ) : __( 'Show all', 'sugarcommerce' );

		return sprintf(
			'<details class="field-kit__facts-fold"><summary>%s</summary>%s</details>',
			esc_html( $summary ),
			$list
		);
	}

	/**
	 * A value as text: '' for anything that is not a word or a number.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function text( mixed $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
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
			[ 'sections' ]
		);
	}
}
