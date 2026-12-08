<?php
/**
 * Chips: a short list drawn as pills.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Support;

/**
 * A short list as a row of pills: payment methods, currencies, or what a
 * service can tell you, question by question ("Country: Yes", "VPN: Paid
 * plans"). The facts field's `chips` are drawn with it, and any field or
 * screen can draw its own (an `html` field, a panel):
 *
 *     echo Chips::html( [
 *         'Card',
 *         [ 'label' => __( 'VPN', 'my-plugin' ), 'state' => __( 'Paid plans', 'my-plugin' ), 'tone' => 'warning', 'title' => __( 'On the Pro plan and up.', 'my-plugin' ) ],
 *     ] );
 *
 * A chip is a word, or `label`, `state` (said after it, in the tone's
 * colour), `tone` (`success`, `warning`, `muted`, or none) and `title` (on
 * hover). Everything is text and escaped. The look is field-kit.css's
 * (`field-kit__chips`, `field-kit__chip`, `field-kit__chip--{tone}`,
 * `field-kit__chip-state`).
 *
 * @since 1.0.0
 */
final class Chips {

	/**
	 * The tones a chip can take, and the class each is drawn with.
	 *
	 * @since 1.0.0
	 */
	public const array TONES = [
		'success' => 'field-kit__chip--success',
		'warning' => 'field-kit__chip--warning',
		'muted'   => 'field-kit__chip--muted',
	];

	/**
	 * A list of chips, folded behind a disclosure when asked.
	 *
	 * @param mixed                $chips The chips: words, or arrays (`label`, `state`, `tone`, `title`).
	 * @param array<string, mixed> $args  {
	 *     @type bool|string $fold  True for "Show all", or the words for the disclosure. False.
	 *     @type string      $class A class beside the list's own. ''.
	 * }
	 *
	 * @return string Safe markup; '' for none.
	 * @since 1.0.0
	 */
	public static function html( mixed $chips, array $args = [] ): string {
		$items = '';

		foreach ( is_array( $chips ) ? $chips : [] as $chip ) {
			$items .= self::chip( $chip );
		}

		if ( '' === $items ) {
			return '';
		}

		$class = trim( 'field-kit__chips ' . (string) ( $args['class'] ?? '' ) );
		$list  = '<ul class="' . esc_attr( $class ) . '" role="list">' . $items . '</ul>';
		$fold  = $args['fold'] ?? false;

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
	 * One chip.
	 *
	 * @param mixed $chip A word, or an array.
	 *
	 * @return string Safe markup; '' for nothing to say.
	 * @since 1.0.0
	 */
	private static function chip( mixed $chip ): string {
		if ( ! is_array( $chip ) ) {
			$chip = [ 'label' => $chip ];
		}

		$label = self::text( $chip['label'] ?? '' );
		$state = self::text( $chip['state'] ?? '' );

		if ( '' === $label && '' === $state ) {
			return '';
		}

		$tone  = is_string( $chip['tone'] ?? null ) && isset( self::TONES[ $chip['tone'] ] ) ? ' ' . self::TONES[ $chip['tone'] ] : '';
		$title = self::text( $chip['title'] ?? '' );

		return sprintf(
			'<li class="field-kit__chip%1$s"%2$s>%3$s%4$s</li>',
			$tone,
			'' !== $title ? ' title="' . esc_attr( $title ) . '"' : '',
			// A word alone is the chip's text; beside a state, a part of its own.
			'' === $state ? esc_html( $label ) : ( '' !== $label ? '<span class="field-kit__chip-label">' . esc_html( $label ) . '</span>' : '' ),
			'' !== $state ? '<span class="field-kit__chip-state">' . esc_html( $state ) . '</span>' : ''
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
}
