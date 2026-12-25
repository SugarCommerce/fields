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
		'text'            => Types\Text\TextType::class,
		'email'           => Types\Text\EmailType::class,
		'url'             => Types\Text\UrlType::class,
		'tel'             => Types\Text\TelType::class,
		'password'        => Types\Text\PasswordType::class,
		'hidden'          => Types\Text\HiddenType::class,
		'number'          => Types\Text\NumberType::class,
		'percentage'      => Types\Text\PercentageType::class,
		'range'           => Types\Text\RangeType::class,
		'textarea'        => Types\Text\TextareaType::class,
		'code'            => Types\Text\CodeType::class,
		'code_generator'  => Types\Text\CodeGeneratorType::class,
		'slug'            => Types\Text\SlugType::class,
		'dimension'       => Types\Text\DimensionType::class,
		'duration'        => Types\Text\DurationType::class,
		'rating'          => Types\Text\RatingType::class,
		'wysiwyg'         => Types\Text\WysiwygType::class,

		// Date and colour.
		'date'            => Types\Text\DateType::class,
		'time'            => Types\Text\TimeType::class,
		'datetime'        => Types\Text\DatetimeType::class,
		'color'           => Types\Text\ColorType::class,

		// Choice.
		'select'          => Types\Choice\SelectType::class,
		'enhanced_select' => Types\Choice\EnhancedSelectType::class,
		'select_multiple' => Types\Choice\SelectMultipleType::class,
		'checkbox'        => Types\Choice\CheckboxType::class,
		'toggle'          => Types\Choice\ToggleType::class,
		'radio'           => Types\Choice\RadioType::class,
		'checkbox_group'  => Types\Choice\CheckboxGroupType::class,
		'button_group'    => Types\Choice\ButtonGroupType::class,
		'country'         => Types\Choice\CountryType::class,
		'currency'        => Types\Choice\CurrencyType::class,
		'region'          => Types\Choice\RegionType::class,
		'address'         => Types\Choice\AddressType::class,
		'location'        => Types\Choice\LocationType::class,

		// Media.
		'image'           => Types\Media\ImageType::class,
		'file'            => Types\Media\FileType::class,
		'upload'          => Types\Media\UploadType::class,
		'file_url'        => Types\Media\FileUrlType::class,
		'embed'           => Types\Media\EmbedType::class,
		'gallery'         => Types\Media\GalleryType::class,

		// Relational — one search endpoint behind all of them.
		'post'            => Types\Relational\PostType::class,
		'page'            => Types\Relational\PageType::class,
		'user'            => Types\Relational\UserType::class,
		'taxonomy'        => Types\Relational\TaxonomyType::class,
		'icon'            => Types\Relational\IconType::class,
		'ajax'            => Types\Relational\AjaxType::class,

		// Nested — children go through this same registry and renderer.
		'group'           => Types\Nested\GroupType::class,
		'repeater'        => Types\Nested\RepeaterType::class,
		'flexible'        => Types\Nested\FlexibleType::class,
		'files'           => Types\Nested\FilesType::class,
		'attachments'     => Types\Nested\AttachmentsType::class,
		'list'            => Types\Nested\ListType::class,
		'key_value'       => Types\Nested\KeyValueType::class,
		'card_choice'     => Types\Nested\CardChoiceType::class,

		// Composite — several controls stored under one key.
		'date_range'      => Types\Composite\DateRangeType::class,
		'time_range'      => Types\Composite\TimeRangeType::class,
		'amount_type'     => Types\Composite\AmountType::class,
		'money'           => Types\Composite\MoneyType::class,
		'tags'            => Types\Composite\TagsType::class,
		'sortable'        => Types\Composite\SortableType::class,

		'email_editor'    => Types\Composite\EmailEditorType::class,
		'license'         => Types\Composite\LicenseType::class,

		// Actions and escape hatches.
		'clipboard'       => Types\Actions\ClipboardType::class,
		'action_button'   => Types\Actions\ActionButtonType::class,
		'custom'          => Types\Actions\CustomType::class,

		// Layout — these render and store nothing.
		'heading'         => Types\Layout\HeadingType::class,
		'separator'       => Types\Layout\SeparatorType::class,
		'tab'             => Types\Layout\TabType::class,
		'accordion'       => Types\Layout\AccordionType::class,
		'message'         => Types\Layout\MessageType::class,
		'html'            => Types\Layout\HtmlType::class,
		'facts'           => Types\Layout\FactsType::class,
		'rows'            => Types\Layout\RowsType::class,
		'preview'         => Types\Layout\PreviewType::class,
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
