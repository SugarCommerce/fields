<?php
/**
 * What a check found, a row a finding.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Support;

use SugarCommerce\Fields\Icons\Glyphs;

/**
 * The rows an action button with `'report' => 'rows'` shows: each an icon
 * for how it went (a tick, a warning, a cross -- with the word for screen
 * readers), a short label in bold and the detail beside it, and a value
 * in code with a Copy button where there is one to copy (an address, a
 * command). The script draws the same rows from a handler's `data.rows`
 * (fields/actions/action-button.js), so the two stay one shape.
 *
 * A row: `tone` (success, warning, error), `label`, `detail`, and `code`
 * (copied by its button).
 *
 * @since 1.6.0
 */
final class CheckRows {

	/**
	 * The tones, from best to worst.
	 *
	 * @var string[]
	 */
	public const array TONES = [ 'success', 'warning', 'error' ];

	/**
	 * Rows as they were given, cleaned.
	 *
	 * @param mixed $rows A list of rows.
	 *
	 * @return array<int, array{tone: string, label: string, detail: string, code: string}>
	 * @since 1.0.0
	 */
	public static function clean( mixed $rows ): array {
		$clean = [];

		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$tone    = (string) ( $row['tone'] ?? 'success' );
			$clean[] = [
				'tone'   => in_array( $tone, self::TONES, true ) ? $tone : 'warning',
				'label'  => is_scalar( $row['label'] ?? null ) ? (string) $row['label'] : '',
				'detail' => is_scalar( $row['detail'] ?? null ) ? (string) $row['detail'] : '',
				'code'   => is_scalar( $row['code'] ?? null ) ? (string) $row['code'] : '',
			];
		}

		return $clean;
	}

	/**
	 * The worst tone among rows: '' for none.
	 *
	 * @param array<int, array{tone: string}> $rows The rows.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function worst( array $rows ): string {
		$worst = -1;

		foreach ( $rows as $row ) {
			$worst = max( $worst, (int) array_search( $row['tone'], self::TONES, true ) );
		}

		return $worst < 0 ? '' : self::TONES[ $worst ];
	}

	/**
	 * The rows, drawn.
	 *
	 * @param array<int, array{tone: string, label: string, detail: string, code: string}> $rows The rows.
	 *
	 * @return string Safe markup; '' for none.
	 * @since 1.0.0
	 */
	public static function render( array $rows ): string {
		if ( [] === $rows ) {
			return '';
		}

		$words = [
			'success' => __( 'Passed:', 'sugarcommerce' ),
			'warning' => __( 'Warning:', 'sugarcommerce' ),
			'error'   => __( 'Problem:', 'sugarcommerce' ),
		];

		$items = '';

		foreach ( $rows as $row ) {
			$code = '';

			if ( '' !== $row['code'] ) {
				$code = sprintf(
					' <span class="field-kit__clipboard field-kit__check-code" data-value="%2$s"><code>%1$s</code><button type="button" class="button button-small field-kit__clipboard-copy" aria-label="%3$s">%4$s</button><span class="success hidden field-kit__clipboard-success" aria-hidden="true">%5$s</span><span class="field-kit__clipboard-status screen-reader-text" aria-live="polite"></span></span>',
					esc_html( $row['code'] ),
					esc_attr( $row['code'] ),
					/* translators: %s: what is copied, such as "stripe listen --forward-to …" */
					esc_attr( sprintf( __( 'Copy %s', 'sugarcommerce' ), $row['code'] ) ),
					esc_html__( 'Copy', 'sugarcommerce' ),
					esc_html__( 'Copied!', 'sugarcommerce' )
				);
			}

			$items .= sprintf(
				'<li class="field-kit__check-row %1$s"><span class="field-kit__check-icon">%2$s<span class="screen-reader-text">%3$s </span></span><span class="field-kit__check-text">%4$s%5$s%6$s</span></li>',
				esc_attr( 'field-kit__check-row--' . $row['tone'] ),
				Glyphs::get( $row['tone'], [ 'size' => 18 ] ),
				esc_html( $words[ $row['tone'] ] ),
				'' !== $row['label'] ? '<strong class="field-kit__check-label">' . esc_html( $row['label'] ) . '</strong> ' : '',
				'' !== $row['detail'] ? '<span class="field-kit__check-detail">' . esc_html( $row['detail'] ) . '</span>' : '',
				$code
			);
		}

		return '<ul class="field-kit__check-list">' . $items . '</ul>';
	}
}
