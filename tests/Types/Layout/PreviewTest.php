<?php
/**
 * The preview type.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Layout;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use SugarCommerce\Fields\Rest\LookupController;
use SugarCommerce\Fields\Support\Lookups;
use PHPUnit\Framework\TestCase;
use WP_Error;
use WP_REST_Request;

/**
 * What the server makes of what is typed: drawn first as `html`, with what
 * it follows and the lookup it asks for its script; asked with the values
 * it follows -- only those, each as text, a list keeping its lines -- and
 * answered with the callback's markup.
 */
final class PreviewTest extends TestCase {

	/**
	 * A preview field, drawn.
	 *
	 * @param array<string, mixed> $config Its configuration.
	 *
	 * @return string
	 */
	private function render( array $config ): string {
		$type  = ( new Registry() )->get( 'preview' );
		$field = new Field( 'preview', $type, array_merge( $type->defaults(), [ 'type' => 'preview' ], $config ), null );

		return ( new Renderer() )->render( $field );
	}

	public function test_it_is_drawn_first_with_what_it_follows(): void {
		$html = $this->render(
			[
				'watch'       => [ 'what', 'type' ],
				'wait'        => 350,
				'label'       => 'On a statement',
				'html'        => static fn(): string => '<p>Type something.</p>',
				'lookup_name' => 'panel_preview',
				'callback'    => static fn(): string => '',
			]
		);

		$this->assertStringContainsString( '<div id="preview" class="field-kit__preview" data-preview="panel_preview" data-preview-watch="[&quot;what&quot;,&quot;type&quot;]" data-preview-wait="350" aria-live="polite" data-field-kit-build="sugarcommerce-fields"><p>Type something.</p></div>', $html );

		$this->assertStringContainsString( '<label for="preview">On a statement</label>', $html, 'Under its label, as a field is.' );

		// Nothing to answer it: drawn, never asked.
		$this->assertStringNotContainsString( 'data-preview=', $this->render( [ 'lookup_name' => 'panel_preview' ] ) );
	}

	public function test_its_handler_gets_only_what_it_follows_as_text(): void {
		$given   = null;
		$type    = ( new Registry() )->get( 'preview' );
		$handler = $type->lookup_handler(
			[
				'watch'    => [ 'what', 'rule' ],
				'callback' => static function ( array $values ) use ( &$given ): string {
					$given = $values;

					return '<ul><li>' . esc_html( $values['what'] ) . '</li></ul>';
				},
			]
		);

		$this->assertSame( [ 'html' => "<ul><li>a@example.com\nb.test</li></ul>" ], $handler( [
			'what' => "a@example.com\nb.test",
			'other' => 'x',
			'rule' => [ 'no' ],
		] ) );
		$this->assertSame( [
			'what' => "a@example.com\nb.test",
			'rule' => '',
		], $given );

		$this->assertNull( $type->lookup_handler( [ 'callback' => 'strtoupper' ] ), 'A function named in a string is no callback here.' );
		$this->assertNull( $type->lookup_handler( [] ) );
		$this->assertSame( 'edit_posts', $type->lookup_capability( [] ) );
	}

	public function test_the_route_asks_it_and_says_a_refusal(): void {
		$type = ( new Registry() )->get( 'preview' );

		Lookups::shared()->register( 'shop_preview', $type->lookup_handler( [
			'watch' => [ 'name' ],
			'callback' => static fn( array $values ): string => '<code>' . esc_html( strtoupper( $values['name'] ) ) . '</code>',
		] ), '' );
		Lookups::shared()->register( 'refusing_preview', $type->lookup_handler( [
			'watch' => [ 'name' ],
			'callback' => static fn(): WP_Error => new WP_Error( 'nope', 'Nope.' ),
		] ), '' );

		$controller = new LookupController();
		$ask        = static function ( string $name, array $values ): WP_REST_Request {
			$request = new WP_REST_Request( 'POST', '/preview' );
			$request->set_param( 'name', $name );
			$request->set_param( 'values', $values );

			return $request;
		};

		$this->assertTrue( $controller->check_lookup( $ask( 'shop_preview', [] ) ) );
		$this->assertSame( [ 'html' => '<code>ACME &amp; CO</code>' ], $controller->preview( $ask( 'shop_preview', [ 'name' => 'acme & co' ] ) )->get_data() );
		$this->assertSame( 422, $controller->preview( $ask( 'refusing_preview', [] ) )->get_error_data()['status'] );
		$this->assertSame( 404, $controller->preview( $ask( 'no_such_preview', [] ) )->get_error_data()['status'] );
	}
}
