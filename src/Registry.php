<?php
/**
 * Field Type Registry
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields;

use SugarCommerce\Fields\Contracts\FieldType;
use SugarCommerce\Fields\Types;
use InvalidArgumentException;

/**
 * Resolves a type id to the object that renders and sanitizes it.
 *
 * One registry rather than a match arm per library is what stops the same
 * type existing twice with different behaviour — the state the predecessor
 * libraries reached, where `link` stored `text` in one and `title` in the
 * other, and `sanitize_number` had two incompatible implementations.
 *
 * @since 1.0.0
 */
final class Registry {

	/**
	 * Type id => class name.
	 *
	 * @var array<string, class-string<FieldType>>
	 */
	private const array TYPES = [
		// Text and numeric inputs.
		'text'            => Types\TextType::class,
		'email'           => Types\EmailType::class,
		'url'             => Types\UrlType::class,
		'tel'             => Types\TelType::class,
		'password'        => Types\PasswordType::class,
		'hidden'          => Types\HiddenType::class,
		'number'          => Types\NumberType::class,
		'percentage'      => Types\PercentageType::class,
		'range'           => Types\RangeType::class,
		'textarea'        => Types\TextareaType::class,
		'code'            => Types\CodeType::class,
		'code_generator'  => Types\CodeGeneratorType::class,
		'slug'            => Types\SlugType::class,
		'dimension'       => Types\DimensionType::class,
		'rating'          => Types\RatingType::class,
		'wysiwyg'         => Types\WysiwygType::class,

		// Date and colour.
		'date'            => Types\DateType::class,
		'time'            => Types\TimeType::class,
		'datetime'        => Types\DatetimeType::class,
		'color'           => Types\ColorType::class,

		// Choice.
		'select'          => Types\SelectType::class,
		'enhanced_select' => Types\EnhancedSelectType::class,
		'select_multiple' => Types\SelectMultipleType::class,
		'checkbox'        => Types\CheckboxType::class,
		'toggle'          => Types\ToggleType::class,
		'radio'           => Types\RadioType::class,
		'checkbox_group'  => Types\CheckboxGroupType::class,
		'button_group'    => Types\ButtonGroupType::class,
		'country'         => Types\CountryType::class,
		'currency'        => Types\CurrencyType::class,
		'region'          => Types\RegionType::class,
		'address'         => Types\AddressType::class,
		'location'        => Types\LocationType::class,

		// Media.
		'image'           => Types\ImageType::class,
		'file'            => Types\FileType::class,
		'file_url'        => Types\FileUrlType::class,
		'embed'           => Types\EmbedType::class,
		'gallery'         => Types\GalleryType::class,

		// Relational — one search endpoint behind all of them.
		'post'            => Types\PostType::class,
		'page'            => Types\PageType::class,
		'user'            => Types\UserType::class,
		'taxonomy'        => Types\TaxonomyType::class,
		'icon'            => Types\IconType::class,
		'ajax'            => Types\AjaxType::class,

		// Nested — children go through this same registry and renderer.
		'group'           => Types\GroupType::class,
		'repeater'        => Types\RepeaterType::class,
		'flexible'        => Types\FlexibleType::class,
		'files'           => Types\FilesType::class,
		'attachments'     => Types\AttachmentsType::class,
		'list'            => Types\ListType::class,
		'key_value'       => Types\KeyValueType::class,
		'card_choice'     => Types\CardChoiceType::class,

		// Composite — several controls stored under one key.
		'date_range'      => Types\DateRangeType::class,
		'time_range'      => Types\TimeRangeType::class,
		'amount_type'     => Types\AmountType::class,
		'money'           => Types\MoneyType::class,
		'tags'            => Types\TagsType::class,
		'sortable'        => Types\SortableType::class,

		'email_editor'    => Types\EmailEditorType::class,
		'license'         => Types\LicenseType::class,

		// Actions and escape hatches.
		'clipboard'       => Types\ClipboardType::class,
		'action_button'   => Types\ActionButtonType::class,
		'custom'          => Types\CustomType::class,

		// Layout — these render and store nothing.
		'heading'         => Types\HeadingType::class,
		'separator'       => Types\SeparatorType::class,
		'tab'             => Types\TabType::class,
		'accordion'       => Types\AccordionType::class,
		'message'         => Types\MessageType::class,
		'html'            => Types\HtmlType::class,
		'facts'           => Types\FactsType::class,
	];

	/**
	 * Alternative spellings, mapped to the canonical id.
	 *
	 * The predecessor libraries named the same thing differently. Rather than
	 * pick a winner and break existing config, both resolve — and the
	 * canonical name is the one written in new code.
	 *
	 * @var array<string, string>
	 */
	private const array ALIASES = [
		'switch'        => 'toggle',
		'colour'        => 'color',
		'term'          => 'taxonomy', // post-fields' name for the same field.
		'post_ajax'     => 'post',     // post-fields spelled the AJAX variants
		'taxonomy_ajax' => 'taxonomy', // separately; setting-fields' post/user/
		'user_ajax'     => 'user',     // taxonomy were already AJAX-backed.
		'ajax_select'   => 'ajax',     // flyouts' name for a callback search.
		'hr'            => 'separator',
		'notice'        => 'message',
		'video'         => 'embed',

		// What the settings library called an enhanced select, back when one
		// was built on select2. Not a line of select2 remains anywhere in these
		// libraries, and a type named after it was the last thing in the
		// codebase whose name meant something it no longer is.
		'select2'       => 'enhanced_select',
	];

	/**
	 * Resolved instances, one per type.
	 *
	 * @var array<string, FieldType>
	 */
	private array $instances = [];

	/**
	 * Types registered at runtime by a consumer.
	 *
	 * @var array<string, FieldType>
	 */
	private array $custom = [];

	/**
	 * Register a type, or replace a built-in one.
	 *
	 * @param FieldType $type The type.
	 *
	 * @return self
	 * @since 1.0.0
	 */
	public function register( FieldType $type ): self {
		$this->custom[ $type->id() ] = $type;

		unset( $this->instances[ $type->id() ] );

		return $this;
	}

	/**
	 * Whether a type id resolves.
	 *
	 * @param string $id Type id.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function has( string $id ): bool {
		$id = $this->canonical( $id );

		return isset( $this->custom[ $id ] ) || isset( self::TYPES[ $id ] );
	}

	/**
	 * Resolve a type id.
	 *
	 * @param string $id Type id.
	 *
	 * @return FieldType
	 * @throws InvalidArgumentException When the id is not registered.
	 *
	 * @since 1.0.0
	 */
	public function get( string $id ): FieldType {
		$id = $this->canonical( $id );

		if ( isset( $this->custom[ $id ] ) ) {
			return $this->custom[ $id ];
		}

		if ( ! isset( self::TYPES[ $id ] ) ) {
			throw new InvalidArgumentException(
				sprintf(
					/* translators: 1: field type, 2: comma-separated list of known types */
					esc_html__( 'Unknown field type "%1$s". Known types: %2$s', 'sugarcommerce' ),
					esc_html( $id ),
					esc_html( implode( ', ', $this->ids() ) )
				)
			);
		}

		if ( ! isset( $this->instances[ $id ] ) ) {
			$class = self::TYPES[ $id ];

			// Handed the registry so a nested type can resolve its children,
			// including any the consumer registered.
			$this->instances[ $id ] = new $class( $this );
		}

		return $this->instances[ $id ];
	}

	/**
	 * Every registered type id, canonical names only.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public function ids(): array {
		$ids = array_merge( array_keys( self::TYPES ), array_keys( $this->custom ) );

		sort( $ids );

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Every accepted spelling, including aliases.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public function accepted_ids(): array {
		$ids = array_merge( $this->ids(), array_keys( self::ALIASES ) );

		sort( $ids );

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Resolve an alias to its canonical id.
	 *
	 * @param string $id Type id, possibly an alias.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function canonical( string $id ): string {
		$id = strtolower( trim( $id ) );

		return self::ALIASES[ $id ] ?? $id;
	}
}
