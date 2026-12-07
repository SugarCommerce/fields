<?php
/**
 * Shared Markup Helpers
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Support;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;

/**
 * Fragments more than one renderer needs.
 *
 * A self-labelling control writes its own `<label>`, so the renderer cannot
 * put the required marker inside it. Sharing the fragment here is what stops
 * the two producing different markup — and stops a required checkbox
 * shipping with no marker at all, which is what happened before this existed.
 * The character count is shared for the same reason: a text input and a
 * textarea both draw one, and one script drives both only while they agree.
 *
 * @since 1.0.0
 */
final class Markup {

	/**
	 * The share of a hard limit past which its bar warns.
	 *
	 * @var float
	 */
	public const NEAR = 0.85;

	/**
	 * The visual and announced marker for a required field.
	 *
	 * The asterisk is decorative: `aria-required` on the control is what
	 * conveys the state, so the asterisk is hidden from assistive technology
	 * and the word is supplied for it instead.
	 *
	 * @param bool $required Whether the field is required.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function required_marker( bool $required ): string {
		if ( ! $required ) {
			return '';
		}

		return sprintf(
			'<span class="field-kit__required" aria-hidden="true">*</span><span class="screen-reader-text">%s</span>',
			esc_html__( '(required)', 'sugarcommerce' )
		);
	}

	/**
	 * How much of a limit is used: a bar on the control, and words for
	 * whoever cannot see it.
	 *
	 * The bar is the control's own: a thin fill along its bottom edge, as
	 * wide as the share of the limit that is typed, drawn by the stylesheet
	 * from `--field-kit-fill` and coloured by `data-count-state`. It is not
	 * an element of its own, so it takes no room -- the description sits
	 * straight under the control -- and it lines up with the control
	 * wherever the control is drawn, at whatever width.
	 *
	 * The words are a visually hidden polite live region the control points
	 * `aria-describedby` at: read with the field when it is reached, and
	 * announced once typing pauses (the script waits for that). Rendered
	 * with the count already in it, so the field reads right before the
	 * script runs and if it never does. `data-counter` is the script's hook;
	 * the region follows its control, so the script finds the one before
	 * it -- a count in a repeater row cloned from the template follows its
	 * own input and not the first on the page.
	 *
	 * A soft limit is a length to aim for rather than one that stops
	 * anybody -- a meta description reads best under 160, and can still be
	 * longer. The bar fills towards it and turns to a warning past it.
	 *
	 * @param Attributes $control The control's attributes, which are given
	 *                            the fill, the state and the description.
	 * @param int        $length  Characters in the current value.
	 * @param int        $max     The hard limit, the field's `maxlength`.
	 * @param bool       $wanted  Whether the field wants a count at all.
	 * @param int        $soft    The soft limit, the field's `soft_limit`.
	 *
	 * @return string The live region, or nothing without either limit.
	 * @since 1.0.0
	 */
	public static function counter( Attributes $control, int $length, int $max, bool $wanted = true, int $soft = 0 ): string {
		if ( ! $wanted || ( $max < 1 && $soft < 1 ) ) {
			return '';
		}

		$state = self::count_state( $length, $max, $soft );
		$style = rtrim( trim( (string) $control->get( 'style', '' ) ), ';' );
		$fill  = sprintf( '--field-kit-fill:%s', self::fill( $length, $max, $soft ) );

		$control->add_class( 'field-kit__counted' );
		$control->set( 'style', '' === $style ? $fill : $style . ';' . $fill );
		$control->set_if( '' !== $state, 'data-count-state', $state );

		$region = new Attributes();
		$region->add_class( 'field-kit__count', 'screen-reader-text' );

		// Without an id there is nothing for the control to point at. The
		// renderer always supplies one.
		$id = (string) $control->get( 'id', '' );

		if ( '' !== $id ) {
			$region->set( 'id', $id . '__count' );
			$control->set( 'aria-describedby', trim( (string) $control->get( 'aria-describedby', '' ) . ' ' . $id . '__count' ) );
		}

		$region->set( 'data-counter', true );
		$region->set_if( $soft > 0, 'data-soft', $soft );
		$region->set( 'aria-live', 'polite' );

		return sprintf(
			'<span%s>%s</span>',
			$region->render(),
			esc_html( self::count( $length, $max, $soft ) )
		);
	}

	/**
	 * The share of the bar that is filled, from 0 to 1.
	 *
	 * Measured against the length to aim for where there is one -- that is
	 * the length the bar is there to help somebody reach -- and otherwise
	 * against the most allowed. Full past either.
	 *
	 * @param int $length Characters.
	 * @param int $max    The hard limit, or 0.
	 * @param int $soft   The soft limit, or 0.
	 *
	 * @return string A number CSS reads, "0" to "1".
	 * @since 1.0.0
	 */
	public static function fill( int $length, int $max, int $soft = 0 ): string {
		$target = $soft > 0 ? $soft : $max;

		if ( $target < 1 || $length < 1 ) {
			return '0';
		}

		return (string) round( min( 1, $length / $target ), 4 );
	}

	/**
	 * Where a count stands: what colours the bar and ends the words.
	 *
	 * `over` -- a value saved before the limit was lowered: the browser
	 * stops anyone typing past a maxlength, it does not truncate what was
	 * there, and the person editing has to be told why the form will not
	 * submit. `full` -- at the limit, where the next key does nothing.
	 * `soft` -- past the length to aim for. `near` -- the last 15% before a
	 * hard limit. A soft limit has no `near`: closing in on the length to
	 * aim for is the point, not a warning.
	 *
	 * @param int $length Characters.
	 * @param int $max    The hard limit, or 0.
	 * @param int $soft   The soft limit, or 0.
	 *
	 * @return string One of the four, or '' while there is room.
	 * @since 1.0.0
	 */
	public static function count_state( int $length, int $max, int $soft = 0 ): string {
		if ( $max > 0 && $length > $max ) {
			return 'over';
		}

		if ( $max > 0 && $length === $max ) {
			return 'full';
		}

		if ( $soft > 0 ) {
			return $length > $soft ? 'soft' : '';
		}

		return $max > 0 && $length >= $max * self::NEAR ? 'near' : '';
	}

	/**
	 * The words of a count: "5 of 200 characters", against a soft limit
	 * "5 of 60 characters suggested", with both "5 of 60 characters
	 * suggested, 160 at most" -- and where it stands, when that is news:
	 * "Limit reached."
	 *
	 * @param int $length Characters.
	 * @param int $max    The hard limit, or 0.
	 * @param int $soft   The soft limit, or 0.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function count( int $length, int $max, int $soft = 0 ): string {
		if ( $soft < 1 ) {
			/* translators: 1: characters typed, 2: the most allowed */
			$words = sprintf( __( '%1$d of %2$d characters', 'sugarcommerce' ), $length, $max );
		} elseif ( $max < 1 ) {
			/* translators: 1: characters typed, 2: the length to aim for */
			$words = sprintf( __( '%1$d of %2$d characters suggested', 'sugarcommerce' ), $length, $soft );
		} else {
			/* translators: 1: characters typed, 2: the length to aim for, 3: the most allowed */
			$words = sprintf( __( '%1$d of %2$d characters suggested, %3$d at most', 'sugarcommerce' ), $length, $soft, $max );
		}

		$states = [
			'over' => __( 'Over the limit.', 'sugarcommerce' ),
			'full' => __( 'Limit reached.', 'sugarcommerce' ),
			'soft' => __( 'Longer than suggested.', 'sugarcommerce' ),
		];
		$state  = self::count_state( $length, $max, $soft );

		return isset( $states[ $state ] ) ? $words . '. ' . $states[ $state ] : $words;
	}

	/**
	 * The refusal for text longer than its field's `maxlength`, or nothing.
	 *
	 * Counted in characters, as the count and the browser count.
	 *
	 * @param mixed $value The sanitized value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function too_long( mixed $value, Field $field ): string {
		$max = (int) $field->get( 'maxlength', 0 );

		if ( $max < 1 || ! is_string( $value ) || mb_strlen( $value ) <= $max ) {
			return '';
		}

		return sprintf(
			/* translators: 1: field label, 2: the most characters allowed */
			_n( '%1$s can be at most %2$d character long.', '%1$s can be at most %2$d characters long.', $max, 'sugarcommerce' ),
			Rules::name( $field ),
			$max
		);
	}
}
