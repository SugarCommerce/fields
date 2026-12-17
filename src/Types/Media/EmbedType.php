<?php
/**
 * Embed Field Type
 *
 * @package     SugarCommerce\Fields
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL2+
 * @since       1.4.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Types\Media;

use SugarCommerce\Fields\Attributes;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Types\AbstractInputType;
use SugarCommerce\Plugin\Build;

/**
 * A link to a video or a track, with the player it becomes beside it.
 *
 * The link is what is stored; the player is `sugarcommerce/embeds`', which
 * knows a closed list of platforms, matches their hosts exactly and builds
 * the player's address from the id it finds rather than from what was
 * pasted. A link it cannot frame is refused on save with the platforms it
 * can, so a product's preview is never a link that draws an empty box.
 *
 * The preview follows as somebody types: the script asks the embed
 * endpoint, which makes no request of its own and answers with the iframe
 * the same class would print on the page. `platforms` limits the field
 * (`[ 'youtube', 'vimeo' ]` for video only); `preview => false` leaves the
 * player off.
 *
 * The embeds package is suggested rather than required, so a plugin with no
 * embed field does not carry it. Without it the field is a link with no
 * player, and any link is taken.
 *
 * @since 1.0.0
 */
final class EmbedType extends AbstractInputType {

	/**
	 * The type's id.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function id(): string {
		return 'embed';
	}

	/**
	 * A url input.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	protected function input_type(): string {
		return 'url';
	}

	/**
	 * Configuration defaults: the player is previewed under the link.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	#[\Override]
	public function defaults(): array {
		return [ 'preview' => true ];
	}

	/**
	 * Render the link and the player.
	 *
	 * @param Field      $field      The field.
	 * @param Attributes $attributes Prepared attributes.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function render( Field $field, Attributes $attributes ): string {
		$platforms = self::platforms( (array) $field->get( 'platforms', [] ) );

		$attributes->add_class( 'field-kit__embed-url' );
		$attributes->set_if( '' === $field->placeholder(), 'placeholder', 'https://' );

		$input = parent::render( $field, $attributes );

		if ( ! $field->get( 'preview', true ) ) {
			return $input;
		}

		$preview = self::preview( $this->render_value( $field ), $platforms, $field->label() );

		// `thumbnail`: the player drawn small at the start of the line, a
		// picture of what the link is rather than something to play --
		// for a row in a list of links, where a full player under each
		// one made the list a page long. Inert, so the keyboard and a
		// screen reader pass it by: the link beside it says the same.
		if ( 'thumbnail' === $field->get( 'preview' ) ) {
			return sprintf(
				'<div class="field-kit__embed field-kit__embed--thumbnail" data-embed-platforms="%s" data-embed-title="%s"><div class="field-kit__embed-preview" inert aria-hidden="true"%s>%s</div><div class="field-kit__embed-field">%s<span class="field-kit__embed-status description" aria-live="polite"></span></div></div>',
				esc_attr( implode( ',', $platforms ) ),
				esc_attr( $field->label() ),
				null === $preview ? ' hidden' : '',
				null === $preview ? '' : $preview['html'],
				$input
			);
		}

		return sprintf(
			'<div class="field-kit__embed" data-embed-platforms="%s" data-embed-title="%s">%s<div class="field-kit__embed-preview"%s>%s</div><span class="field-kit__embed-status description" aria-live="polite"></span></div>',
			esc_attr( implode( ',', $platforms ) ),
			esc_attr( $field->label() ),
			$input,
			null === $preview ? ' hidden' : '',
			null === $preview ? '' : $preview['html']
		);
	}

	/**
	 * A clean URL, or nothing.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function sanitize( mixed $value, Field $field ): string {
		return esc_url_raw( trim( $this->scalar( $value ) ) );
	}

	/**
	 * Refuse a link no player can be made from.
	 *
	 * @param mixed $value The sanitized value.
	 * @param Field $field The field.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	#[\Override]
	public function validate( mixed $value, Field $field ): string {
		$message = parent::validate( $value, $field );

		if ( '' !== $message || '' === $value ) {
			return $message;
		}

		// Without the embeds package there is nothing to tell a player from
		// a page, so the link is taken as a link.
		if ( null === self::embeds() ) {
			return '';
		}

		$platforms = self::platforms( (array) $field->get( 'platforms', [] ) );

		return null === self::preview( (string) $value, $platforms ) ? self::refusal( $platforms ) : '';
	}

	/**
	 * The player a link becomes, or null when it cannot be framed.
	 *
	 * @param string   $url       The link.
	 * @param string[] $platforms Platform ids allowed; empty for every one.
	 * @param string   $title     What the player is of, for its title.
	 *
	 * @return array{html: string, platform: string, label: string, url: string}|null
	 * @since 1.0.0
	 */
	public static function preview( string $url, array $platforms = [], string $title = '' ): ?array {
		$embeds = self::embeds();

		if ( '' === trim( $url ) || null === $embeds ) {
			return null;
		}

		$only  = self::cases( $platforms );
		$embed = $embeds::embed( $url, $only );

		if ( null === $embed ) {
			return null;
		}

		return [
			'html'     => $embed->html( $title, [ 'class' => 'field-kit__embed-frame' ] ),
			'platform' => $embed->platform->value,
			'label'    => $embed->platform->label(),
			'url'      => $embed->url,
		];
	}

	/**
	 * Why a link was refused, naming what would be taken.
	 *
	 * @param string[] $platforms Platform ids allowed; empty for every one.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function refusal( array $platforms = [] ): string {
		$names = array_map( static fn( object $platform ): string => $platform->label(), self::cases( $platforms ) );

		return sprintf(
			/* translators: %s: platform names, such as "YouTube, Vimeo" */
			__( 'That link cannot be played here. Paste a link to %s.', 'sugarcommerce' ),
			implode( ', ', $names )
		);
	}

	/**
	 * The platform ids a field allows, of the ones it asked for.
	 *
	 * @param array<int, string> $asked The field's `platforms`; empty for every one.
	 *
	 * @return string[] None where the build has no embeds package.
	 * @since 1.0.0
	 */
	public static function platforms( array $asked ): array {
		$known = array_column( self::known(), 'value' );
		$asked = array_map( 'strval', $asked );

		return array_values( [] === $asked ? $known : array_intersect( $known, $asked ) );
	}

	/**
	 * Platform ids as the embeds package's cases, never an empty list where
	 * it is in the build.
	 *
	 * @param string[] $platforms Platform ids.
	 *
	 * @return \BackedEnum[] The embeds package's Models\Platform cases.
	 * @since 1.0.0
	 */
	private static function cases( array $platforms ): array {
		$known = self::known();
		$cases = array_filter( $known, static fn( \BackedEnum $platform ): bool => in_array( $platform->value, $platforms, true ) );

		return [] === $cases ? $known : array_values( $cases );
	}

	/**
	 * Every platform the embeds package can draw a player for.
	 *
	 * @return \BackedEnum[] Its Models\Platform cases; none where the build has no such package.
	 * @since 1.0.0
	 */
	private static function known(): array {
		$platform = null === self::embeds() ? '' : Build::sibling( __NAMESPACE__, 4, 'Embeds\\Models\\Platform' );

		return '' === $platform || ! enum_exists( $platform )
			? []
			: array_values( array_filter( $platform::cases(), static fn( \BackedEnum $one ): bool => $one->embeddable() ) );
	}

	/**
	 * sugarcommerce/embeds' Embeds in this build, when the build has it.
	 *
	 * Asked through Build::sibling() rather than imported: a plugin that
	 * bundles fields without embeds would otherwise find SugarCart's
	 * unprefixed copy, or another plugin's.
	 *
	 * @return class-string|null
	 * @since 1.0.0
	 */
	private static function embeds(): ?string {
		$embeds = Build::sibling( __NAMESPACE__, 4, 'Embeds\\Embeds' );

		return class_exists( $embeds ) ? $embeds : null;
	}

	/**
	 * Not in a list table's row: a player does not fit one.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	#[\Override]
	public function supports_inline(): bool {
		return false;
	}

	/**
	 * Configuration this type reads.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	#[\Override]
	public function config_keys(): array {
		return array_merge( parent::config_keys(), [ 'platforms', 'preview' ] );
	}
}
