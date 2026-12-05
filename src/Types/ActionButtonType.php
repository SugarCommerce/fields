<?php
/**
 * Action Button Field Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Utils\Runtime;
use SugarCommerce\Fields\Contracts\AdminOnly;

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
 * card's title.
 */
final class ActionButtonType extends AbstractType implements AdminOnly {

	/**
	 * Render the button and its status region.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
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

		// The hidden preview region is where the script puts a handler's
		// data.html. Rendered here rather than created on demand, so the
		// markup a handler returns has somewhere to go on every screen.
		return sprintf(
			'<div class="field-kit__action-wrap"' . Runtime::stamp() . '><button%s>%s</button>' .
			'<span class="spinner field-kit__action-spinner"></span>' .
			'<span class="field-kit__action-status" aria-live="polite"></span>' .
			'<div class="field-kit__action-preview" hidden></div></div>',
			$attributes->render(),
			esc_html( (string) $field->get( 'button_label', $field->label() ) )
		);
	}

	/**
	 * A button stores nothing.
	 *
	 * @return bool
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
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): mixed {
		return null;
	}

	/**
	 * The configuration keys this type reads.
	 *
	 * @return string[]
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge(
			parent::config_keys(),
			[ 'action', 'action_names', 'button_label', 'confirm', 'unsaved', 'variant' ]
		);
	}
}
