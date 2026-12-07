<?php
/**
 * Action Button Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Actions;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Contracts\AdminOnly;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Support\CheckRows;
use SugarCommerce\Fields\Types\AbstractType;
use SugarCommerce\Fields\Utils\Runtime;

/**
 * A button that runs a registered action over REST.
 *
 * `type="button"`, so it never submits the surrounding form by accident —
 * the default for a button inside a form is submit, which is a common and
 * confusing bug. The result is announced through a polite live region.
 *
 * `unsaved`, a message: said instead of running while anything in the
 * button's settings card (or its form) differs from what it held on load
 * -- for a button that checks what is saved ("Save first"). A handler may
 * hand back `data.status` (`label`, `tone`) for the pill beside the
 * card's title, `data.tone` (warning, say) for its message, and
 * `data.note` for the quiet line under it. `result` is what it said last
 * time, shown until it is pressed again (result()).
 *
 * `'report' => 'rows'` makes it a check: what it found is a list of rows
 * (CheckRows) in a block tinted by the worst of them, from `result` on
 * load and a handler's `data.rows` after, with the button, its spinner
 * and the note ("Checked 5 minutes ago") along the foot; the block is
 * dimmed while it asks. A check's `html` -- in `result`, or a handler's
 * `data.html` -- is shown under the rows (what to paste, a button for the
 * fix), and each answer replaces it: one without any clears it.
 *
 * @since 1.0.0
 */
final class ActionButtonType extends AbstractType implements AdminOnly {

	/**
	 * Render the button and its status region.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$attributes->set( 'type', 'button' );
		$attributes->add_class(
			'button',
			(string) $field->get( 'variant', 'secondary' ) === 'primary' ? 'button-primary' : 'button-secondary',
			'field-kit__action'
		);
		// The registered name, not the local one: the endpoint resolves
		// against a server-side registry, so a button naming anything else
		// reaches nothing.
		$names = (array) $field->get( 'action_names', [] );

		$attributes->set( 'data-action', (string) ( $names['run'] ?? $field->get( 'action', '' ) ) );
		$attributes->set( 'data-endpoint', rest_url( Runtime::rest_namespace() . '/action' ) );
		$attributes->set( 'data-nonce', wp_create_nonce( 'wp_rest' ) );
		$attributes->remove( 'name' );

		if ( $field->has( 'confirm' ) ) {
			$attributes->set( 'data-confirm', (string) $field->get( 'confirm' ) );
		}

		// Said in place of running while the card around the button holds
		// changes not yet saved: for a button that checks what is saved.
		if ( '' !== (string) $field->get( 'unsaved', '' ) ) {
			$attributes->set( 'data-unsaved', (string) $field->get( 'unsaved' ) );
		}

		$result = self::result( $field->get( 'result' ) );

		if ( 'rows' === $field->get( 'report' ) ) {
			return self::check( $attributes, (string) $field->get( 'button_label', $field->label() ), $result );
		}

		// The hidden preview region is where the script puts a handler's
		// data.html. Rendered here rather than created on demand, so the
		// markup a handler returns has somewhere to go on every screen.
		return sprintf(
			'<div class="field-kit__action-wrap"' . Runtime::stamp() . '><button%s>%s</button>' .
			'<span class="spinner field-kit__action-spinner"></span>' .
			'<span class="field-kit__action-status%s" aria-live="polite">%s</span>' .
			'<span class="field-kit__action-note"%s>%s</span>' .
			'<div class="field-kit__action-preview" hidden></div></div>',
			$attributes->render(),
			esc_html( (string) $field->get( 'button_label', $field->label() ) ),
			'' === $result['message'] ? '' : ' field-kit__status--' . $result['tone'],
			esc_html( $result['message'] ),
			'' === $result['note'] ? ' hidden' : '',
			esc_html( $result['note'] )
		);
	}

	/**
	 * A check's report: what it found, a row a finding, in a block tinted
	 * by the worst of them, and under it the button, the spinner and when
	 * it was last asked.
	 *
	 * @param Attributes                                                                                   $attributes The button's.
	 * @param string                                                                                       $label      Its words.
	 * @param array{message: string, tone: string, note: string, rows: array<int, array<string, string>>, html: string} $result     What it said last.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function check( Attributes $attributes, string $label, array $result ): string {
		$rows  = $result['rows'];
		$worst = CheckRows::worst( $rows );

		return sprintf(
			'<div class="field-kit__action-wrap field-kit__check%1$s"' . Runtime::stamp() . '>' .
			'<div class="field-kit__action-status field-kit__check-result" aria-live="polite">%2$s</div>' .
			'<div class="field-kit__check-foot"><button%3$s>%4$s</button><span class="spinner field-kit__action-spinner"></span>' .
			'<span class="field-kit__action-note"%5$s>%6$s</span></div>' .
			'<div class="field-kit__action-preview"%7$s>%8$s</div></div>',
			'' === $worst ? '' : ' field-kit__check--' . $worst,
			CheckRows::render( $rows ),
			$attributes->render(),
			esc_html( $label ),
			'' === $result['note'] ? ' hidden' : '',
			esc_html( $result['note'] ),
			'' === $result['html'] ? ' hidden' : '',
			$result['html']
		);
	}

	/**
	 * What the button said last time, to show until it is pressed again:
	 * `result`, an array of `message`, `tone` (success, warning or error)
	 * and `note` (a quiet line under it: "Checked 5 minutes ago"), and for
	 * a button with `'report' => 'rows'`, `rows` (CheckRows) and `html`
	 * (markup under them, through wp_kses_post()); or a closure returning
	 * one, asked when the button is drawn.
	 *
	 * @param mixed $result The field's `result`.
	 *
	 * @return array{message: string, tone: string, note: string, rows: array<int, array{tone: string, label: string, detail: string, code: string}>, html: string}
	 * @since 1.0.0
	 */
	private static function result( mixed $result ): array {
		if ( $result instanceof \Closure ) {
			$result = $result();
		}

		$result = is_array( $result ) ? $result : [];
		$tone   = (string) ( $result['tone'] ?? 'success' );

		return [
			'message' => is_scalar( $result['message'] ?? null ) ? (string) $result['message'] : '',
			'tone'    => in_array( $tone, [ 'success', 'warning', 'error' ], true ) ? $tone : 'success',
			'note'    => is_scalar( $result['note'] ?? null ) ? (string) $result['note'] : '',
			'rows'    => CheckRows::clean( $result['rows'] ?? [] ),
			'html'    => is_string( $result['html'] ?? null ) ? wp_kses_post( $result['html'] ) : '',
		];
	}

	/**
	 * A button stores nothing.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function stores_value(): bool {
		return false;
	}

	/**
	 * Nothing to sanitize.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return null
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): mixed {
		return null;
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
			[ 'action', 'action_names', 'button_label', 'confirm', 'report', 'result', 'unsaved', 'variant' ]
		);
	}
}
