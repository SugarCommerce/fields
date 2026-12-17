<?php
/**
 * Base Nested Type
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;

/**
 * Types that render other fields inside themselves.
 *
 * Children go through the same registry and the same renderer as any other
 * field, so a field nested three deep gets identical markup, identical
 * sanitizing and identical accessibility to one at the top level. The
 * predecessor libraries re-implemented a cut-down renderer for nested
 * fields, which is why a group rendered as a single empty text input when
 * its config used `fields` rather than `sub_fields`.
 *
 * @since 1.0.0
 */
abstract class AbstractNestedType extends AbstractType {

	/**
	 * Build a child field.
	 *
	 * @param Field                $owner  Parent field.
	 * @param string               $key    Child key.
	 * @param array<string, mixed> $config Child config.
	 * @param mixed                $value  Child value.
	 * @param string               $prefix Input-name prefix for the child.
	 * @param string               $scope  Extra id discriminator, such as a
	 *                                     repeater row index. Ids must be
	 *                                     unique across the document: a
	 *                                     duplicate silently breaks every
	 *                                     label association below the first.
	 *
	 * @return Field|null
	 * @since 1.0.0
	 */
	protected function child( Field $owner, string $key, array $config, mixed $value, string $prefix, string $scope = '' ): ?Field {
		$registry = $this->registry ?? new Registry();
		$type     = (string) ( $config['type'] ?? 'text' );

		if ( ! $registry->has( $type ) ) {
			return null;
		}

		$resolved = $registry->get( $type );

		$config = array_merge(
			$resolved->defaults(),
			$config,
			$this->child_config_extras(),
			[
				'input_name' => $prefix . '[' . $key . ']',
				'input_id'   => sanitize_key( $owner->input_id() . ( '' === $scope ? '' : '_' . $scope ) . '_' . $key ),
			]
		);

		return new Field( $key, $resolved, $config, $value );
	}

	/**
	 * Configuration every child of this type receives.
	 *
	 * Nothing by default. A repeater adds `inline`, because a control in a
	 * row has one line to fit in and some types draw differently when that
	 * is true — a file field puts its picker inside the input rather than
	 * on labelled buttons beneath it.
	 *
	 * A group is not a row: its children are a normal stack of fields with
	 * normal labels, so it inherits the empty list.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	protected function child_config_extras(): array {
		return [];
	}

	/**
	 * Render every child of a parent.
	 *
	 * A child may name another in `joined`: that one's control is then drawn
	 * inside this one's box, at its end -- a price and how often it is paid,
	 * a length and what it is counted in -- rather than as a field of its
	 * own. Each is still a field: named, saved and watched as it was.
	 *
	 * @param Field                $owner       Parent field.
	 * @param array<string, mixed> $values      Current values keyed by child key.
	 * @param string               $prefix      Input-name prefix.
	 * @param string               $scope       Extra id discriminator.
	 * @param array|null           $fields      The children, where the owner's own
	 *                                          sub_fields() are not the list.
	 * @param bool                 $with_labels Whether each child draws its label.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function render_children( Field $owner, array $values, string $prefix, string $scope = '', ?array $fields = null, bool $with_labels = true ): string {
		$renderer = new Renderer();
		$markup   = '';

		// A caller may hand its own list in, where the owner's sub_fields()
		// is not the answer.
		$fields = $fields ?? $owner->sub_fields();
		$joined = array_intersect( array_map( 'strval', array_column( $fields, 'joined' ) ), array_map( 'strval', array_keys( $fields ) ) );

		foreach ( $fields as $key => $config ) {
			if ( in_array( (string) $key, $joined, true ) ) {
				continue;
			}

			$config = (array) $config;
			$beside = (string) ( $config['joined'] ?? '' );

			if ( in_array( $beside, $joined, true ) ) {
				$config['joined_control'] = $this->render_children( $owner, $values, $prefix, $scope, [ $beside => $fields[ $beside ] ], false );
			}

			$child = $this->child( $owner, (string) $key, $config, $values[ $key ] ?? null, $prefix, $scope );

			if ( null !== $child ) {
				$markup .= $renderer->render( $child, '', $with_labels );
			}
		}

		return $markup;
	}

	/**
	 * Sanitize every child of a parent.
	 *
	 * Each child is built around what it already holds, where the caller
	 * knows. A type's sanitizer may consult its stored value -- a licence
	 * refuses to write its own mask back over the real key -- and a child built with
	 * nothing behind it lost both the first time its parent was saved.
	 *
	 * @param Field                $owner  Parent field.
	 * @param mixed                $value  Raw submitted value for the whole group.
	 * @param array|null           $fields The children, where the owner's own
	 *                                     list is not the answer.
	 * @param array<string, mixed> $stored What the children currently hold.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	protected function sanitize_children( Field $owner, mixed $value, ?array $fields = null, array $stored = [] ): array {
		$registry = $this->registry ?? new Registry();
		$value    = is_array( $value ) ? $value : [];
		$clean    = [];

		foreach ( $fields ?? $owner->sub_fields() as $key => $config ) {
			$type = (string) ( $config['type'] ?? 'text' );

			if ( ! $registry->has( $type ) ) {
				continue;
			}

			$resolved = $registry->get( $type );

			if ( ! $resolved->stores_value() ) {
				continue;
			}

			$child = new Field(
				(string) $key,
				$resolved,
				array_merge( $resolved->defaults(), (array) $config ),
				$stored[ $key ] ?? null
			);

			$clean[ $key ] = $resolved->sanitize( $value[ $key ] ?? null, $child );
		}

		return $clean;
	}

	/**
	 * An object built from the type's own children.
	 *
	 * Derived rather than declared, so a group's schema cannot drift from the
	 * fields it actually renders.
	 *
	 * @param Field $field The field.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function schema( Field $field ): array {
		$registry   = $this->registry ?? new Registry();
		$properties = [];

		foreach ( $field->sub_fields() as $key => $config ) {
			$type = (string) ( $config['type'] ?? 'text' );

			if ( ! $registry->has( $type ) ) {
				continue;
			}

			$child = $registry->get( $type );

			if ( ! $child->stores_value() ) {
				continue;
			}

			$properties[ (string) $key ] = $child->schema(
				new Field( (string) $key, $child, array_merge( $child->defaults(), (array) $config ), null )
			);
		}

		return [
			'type'       => 'object',
			'properties' => $properties,
		];
	}
}
