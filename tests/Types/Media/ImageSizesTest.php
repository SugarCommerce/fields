<?php
/**
 * An image's size, and card descriptions in a tooltip.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Media;

use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\FieldSet;
use PHPUnit\Framework\TestCase;

/**
 * `sizes` on an image field: Small / Medium / Large drawn over the picture,
 * the picture drawn at the height chosen, and the size stored beside the
 * image -- not inside it, where everything that reads the image as an
 * attachment id would have to learn otherwise.
 */
final class ImageSizesTest extends TestCase {

	/**
	 * A logo with three sizes, as a settings page configures one.
	 *
	 * @param array<string, mixed> $config Anything to add or change.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function configs( array $config = [] ): array {
		return [
			'logo' => array_merge(
				[
					'type'         => 'image',
					'label'        => 'Logo',
					'sizes'        => [
						'small'  => [
							'label'  => 'Small',
							'height' => 32,
						],
						'medium' => [
							'label'  => 'Medium',
							'height' => 48,
						],
						'large'  => 72,
					],
					'size_key'     => 'logo_height',
					'size_default' => 'medium',
					'size_label'   => 'Logo size',
				],
				$config
			),
		];
	}

	/**
	 * Drawn: a radio for each size, named as a sibling of the image, the
	 * stored one chosen, and the picture's frame at its height.
	 *
	 * @return void
	 */
	public function test_the_sizes_are_radios_over_the_picture_at_the_height_chosen(): void {
		$set  = new FieldSet( $this->configs(), new ArrayContext( [
			'logo' => 7,
			'logo_height' => 'large',
		] ), 'opts' );
		$html = $set->render_field( $set->field( 'logo' ) );

		$this->assertStringContainsString( '<div class="field-kit__media-stage" style="--field-kit-media-height:72px">', $html );
		$this->assertStringContainsString( '<legend class="screen-reader-text">Logo size</legend>', $html );
		$this->assertMatchesRegularExpression( '#<input class="field-kit__media-size-input" type="radio" name="opts\[logo_height\]" value="large" data-height="72" checked />#', $html );
		$this->assertMatchesRegularExpression( '#<input class="field-kit__media-size-input" type="radio" name="opts\[logo_height\]" value="small" data-height="32" />#', $html );

		// A size given as a bare height is named after its key.
		$this->assertStringContainsString( '<span>Large</span>', $html );

		// The image itself is still the image's id.
		$this->assertMatchesRegularExpression( '#name="opts\[logo\]"[^>]*value="7"#', $html );
	}

	/**
	 * Nothing stored, or something not offered: the default, else the first.
	 *
	 * @return void
	 */
	public function test_the_default_size_until_one_is_chosen(): void {
		foreach ( [ [], [ 'logo_height' => 'enormous' ] ] as $stored ) {
			$set = new FieldSet( $this->configs(), new ArrayContext( [ 'logo' => 7 ] + $stored ), 'opts' );

			$this->assertStringContainsString( '--field-kit-media-height:48px', $set->render_field( $set->field( 'logo' ) ) );
		}

		$set = new FieldSet( $this->configs( [ 'size_default' => '' ] ), new ArrayContext( [ 'logo' => 7 ] ), 'opts' );

		$this->assertStringContainsString( '--field-kit-media-height:32px', $set->render_field( $set->field( 'logo' ) ) );
	}

	/**
	 * Saved beside the image, under its own key; a size not offered is not
	 * stored; and a write that does not carry a size leaves it alone.
	 *
	 * @return void
	 */
	public function test_the_size_is_saved_beside_the_image(): void {
		$context = new ArrayContext( [] );
		$set     = new FieldSet( $this->configs(), $context, 'opts' );

		$set->save( [
			'logo' => '7',
			'logo_height' => 'small',
		] );

		$this->assertSame( [
			'logo' => 7,
			'logo_height' => 'small',
		], $context->values() );

		$set->save( [ 'logo' => '8' ] );

		$this->assertSame( [
			'logo' => 8,
			'logo_height' => 'small',
		], $context->values() );

		$set->save( [
			'logo' => '8',
			'logo_height' => 'huge',
		] );

		$this->assertSame( [ 'logo' => 8 ], $context->values() );

		// Without its own key, beside the image's.
		$context = new ArrayContext( [] );
		$set     = new FieldSet( $this->configs( [ 'size_key' => '' ] ), $context, 'opts' );

		$set->save( [
			'logo' => '7',
			'logo_size' => 'large',
		] );

		$this->assertSame( [
			'logo' => 7,
			'logo_size' => 'large',
		], $context->values() );
	}

	/**
	 * An image field without sizes is drawn and saved as it always was.
	 *
	 * @return void
	 */
	public function test_an_image_without_sizes_is_unchanged(): void {
		$context = new ArrayContext( [] );
		$set     = new FieldSet( [ 'logo' => [ 'type' => 'image' ] ], $context, 'opts' );

		$this->assertStringNotContainsString( 'field-kit__media-stage', $set->render_field( $set->field( 'logo' ) ) );

		$set->save( [
			'logo' => '7',
			'logo_size' => 'large',
		] );

		$this->assertSame( [ 'logo' => 7 ], $context->values() );
	}

	/**
	 * The sizes are shown on hover and on focus, and always where nothing
	 * hovers; faded rather than hidden, so Tab still reaches them.
	 *
	 * @return void
	 */
	public function test_the_sizes_show_on_hover_focus_and_touch(): void {
		$css = (string) file_get_contents( dirname( __DIR__, 3 ) . '/assets/css/field-kit.css' );

		$this->assertMatchesRegularExpression( '/\.field-kit__media-stage:hover \.field-kit__media-sizes,\s*\.field-kit__media-stage:focus-within \.field-kit__media-sizes \{\s*opacity: 1;/', $css );
		$this->assertMatchesRegularExpression( '/@media \(hover: none\) \{\s*\.field-kit__media-sizes \{\s*opacity: 1;/', $css );
		$this->assertDoesNotMatchRegularExpression( '/\.field-kit__media-sizes \{[^}]*(display:\s*none|visibility:\s*hidden)/', $css );
		$this->assertMatchesRegularExpression( '/\.field-kit__media-stage \.field-kit__media-preview img \{[^}]*height: var\(--field-kit-media-height/', $css );
	}

	/**
	 * `tooltips` on a card choice: the description over the card, still in
	 * its label.
	 *
	 * @return void
	 */
	public function test_card_descriptions_can_be_a_tooltip(): void {
		$configs = [
			'design' => [
				'type'     => 'card_choice',
				'label'    => 'Design',
				'tooltips' => true,
				'options'  => [
					'banner' => [
						'label'       => 'Banner',
						'description' => 'A band of colour.',
					],
				],
			],
		];
		$set     = new FieldSet( $configs, new ArrayContext( [] ), 'opts' );
		$html    = $set->render_field( $set->field( 'design' ) );

		$this->assertStringContainsString( 'class="field-kit__cards field-kit__cards--tooltips"', $html );
		$this->assertMatchesRegularExpression( '#<label class="field-kit__card">.*<span class="field-kit__card-description">A band of colour\.</span></span></label>#s', $html );

		unset( $configs['design']['tooltips'] );
		$set = new FieldSet( $configs, new ArrayContext( [] ), 'opts' );

		$this->assertStringContainsString( 'class="field-kit__cards"', $set->render_field( $set->field( 'design' ) ) );

		$css = (string) file_get_contents( dirname( __DIR__, 3 ) . '/assets/css/field-kit.css' );

		$this->assertMatchesRegularExpression( '/\.field-kit__cards--tooltips \.field-kit__card:hover \.field-kit__card-description,\s*\.field-kit__cards--tooltips \.field-kit__card:has\( \.field-kit__card-input:focus-visible \) \.field-kit__card-description \{\s*display: block;/', $css );
	}
}
