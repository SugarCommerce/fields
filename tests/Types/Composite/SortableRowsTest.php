<?php
/**
 * A sortable of the caller's own rows.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Composite;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * With a `row` callback each row is the caller's markup between the kit's
 * handle and switch, in the stored order with any new option after; the
 * order of the rows switched off is kept, the switches say which are on,
 * `min` of them stay on when saved, and the words are the caller's.
 */
final class SortableRowsTest extends TestCase {

	private const array OPTIONS = [
		'stripe' => 'Stripe',
		'paypal' => 'PayPal',
		'bank'   => 'Bank transfer',
	];

	/**
	 * A sortable of rows.
	 *
	 * @param array<string, mixed> $config Over the defaults.
	 * @param mixed                $value  Its value.
	 */
	private function field( array $config = [], mixed $value = null ): Field {
		$type = ( new Registry() )->get( 'sortable' );

		return new Field(
			'gateways',
			$type,
			array_merge(
				$type->defaults(),
				[
					'label'      => 'Gateways',
					'input_name' => 'shop[gateways]',
					'options'    => self::OPTIONS,
					'selectable' => true,
					'appearance' => 'switch',
					'keep_order' => true,
					'min'        => 1,
					'lead'       => true,
					'row'        => static fn( string $key, string $label, bool $on ): array => [
						'body'   => '<b class="name">' . $label . ( $on ? ' on' : ' off' ) . '</b><span data-sortable-lead hidden>Default</span>',
						'after'  => '<a class="button" href="/manage/' . $key . '">Manage</a>',
						'prefer' => 'bank' !== $key,
					],
				],
				$config
			),
			$value
		);
	}

	private function render( Field $field ): string {
		return ( new Renderer() )->render( $field );
	}

	public function test_each_row_is_the_callers_between_the_handle_and_the_switch(): void {
		$html = $this->render( $this->field( [
			'class' => 'shop-gateways',
			'head' => '<div class="head">Gateway</div>',
		], [
			'order' => [ 'paypal', 'stripe' ],
			'off' => [ 'stripe' ],
		] ) );

		$this->assertMatchesRegularExpression( '/<div class="field-kit__sortable-rows shop-gateways" data-handles="true">/', $html );
		$this->assertStringContainsString( '<input type="hidden" name="shop[gateways][on][]" value=""><div class="head">Gateway</div><ol class="field-kit__sortable field-kit__sortable--rows" data-drag="lift"', $html );

		// The stored order, and an option not in it after.
		$this->assertSame( [ 'paypal', 'stripe', 'bank' ], $this->keys( $html ) );

		// PayPal: on, its own markup, a handle, a switch and what follows.
		$this->assertMatchesRegularExpression(
			'#<li class="field-kit__sortable-item field-kit__sortable-row" data-key="paypal" data-label="PayPal" data-prefer="1">'
			. '<button type="button" class="field-kit__drag-handle" aria-describedby="[^"]+-help" aria-label="Move PayPal">.*?</button>'
			. '<div class="field-kit__sortable-body"><b class="name">PayPal on</b><span data-sortable-lead hidden>Default</span></div>'
			. '<input type="hidden" name="shop\[gateways\]\[order\]\[\]" value="paypal">'
			. '<div class="field-kit__sortable-on"><label class="field-kit__sortable-switch"><input type="checkbox" class="field-kit__checkbox field-kit__toggle" name="shop\[gateways\]\[on\]\[\]" value="paypal" checked>'
			. '<span class="field-kit__sortable-switch-text">On</span><span class="screen-reader-text">Use PayPal</span></label></div>'
			. '<div class="field-kit__sortable-after"><a class="button" href="/manage/paypal">Manage</a></div></li>#s',
			$html
		);

		// Stripe: off, said in its row and its switch; the bank is not preferred.
		$this->assertStringContainsString( 'field-kit__sortable-row is-off" data-key="stripe"', $html );
		$this->assertStringContainsString( '<b class="name">Stripe off</b>', $html );
		$this->assertStringContainsString( 'value="stripe">', $html );
		$this->assertDoesNotMatchRegularExpression( '/value="stripe" checked/', $html );
		$this->assertStringContainsString( 'data-key="bank" data-label="Bank transfer"><button', $html );

		// The list's words, for the script.
		$this->assertStringContainsString( 'data-moved="%1$s moved to %2$s of %3$s."', $html );
		$this->assertStringContainsString( 'data-min="1" data-min-message="At least one stays on." data-lead="true"', $html );
		$this->assertStringContainsString( '>Press the up or down arrow key to move it.</p><p class="screen-reader-text field-kit__sortable-status" aria-live="assertive"></p></div>', $html );
	}

	public function test_on_can_be_said_outright_and_nothing_said_is_all_on(): void {
		$on = $this->render( $this->field( [], [
			'order' => [ 'bank', 'stripe', 'paypal' ],
			'on' => [ 'bank' ],
		] ) );

		$this->assertSame( [ 'bank', 'stripe', 'paypal' ], $this->keys( $on ) );
		$this->assertSame( 2, substr_count( $on, 'is-off' ) );
		$this->assertStringContainsString( 'value="bank" checked', $on );

		$fresh = $this->render( $this->field() );

		$this->assertSame( [ 'stripe', 'paypal', 'bank' ], $this->keys( $fresh ) );
		$this->assertStringNotContainsString( 'is-off', $fresh );
	}

	public function test_one_row_has_no_handle_and_the_words_are_the_callers(): void {
		$html = $this->render(
			$this->field(
				[
					'options' => [ 'stripe' => 'Stripe' ],
					'labels'  => [
						'switch'     => 'Enabled',
						'switch_for' => 'Offer %s at checkout',
					],
				]
			)
		);

		$this->assertStringNotContainsString( 'field-kit__drag-handle', $html );
		$this->assertStringNotContainsString( 'data-handles', $html );
		$this->assertStringNotContainsString( '-help"', $html );
		$this->assertStringContainsString( '<span class="field-kit__sortable-switch-text">Enabled</span><span class="screen-reader-text">Offer Stripe at checkout</span>', $html );
	}

	public function test_rows_without_switches_post_their_order_alone(): void {
		$html = $this->render(
			$this->field(
				[
					'selectable' => false,
					'keep_order' => false,
					'row'        => static fn( string $key, string $label ): string => '<i>' . $label . '</i>',
				]
			)
		);

		$this->assertStringContainsString( '<li class="field-kit__sortable-item field-kit__sortable-row" data-key="stripe" data-label="Stripe"><input type="hidden" name="shop[gateways][]" value="stripe"><button', $html );
		$this->assertStringContainsString( '<div class="field-kit__sortable-body"><i>Stripe</i></div></li>', $html );
		$this->assertStringNotContainsString( 'field-kit__sortable-switch', $html );
		$this->assertStringNotContainsString( 'data-min', $html );
	}

	public function test_saving_keeps_every_place_and_at_least_min_on(): void {
		$field = $this->field( [ 'min' => 2 ] );
		$clean = $field->type()->sanitize(
			[
				'order' => [ 'paypal', 'nope', 'stripe', 'paypal' ],
				'on'    => [ '', 'stripe' ],
			],
			$field
		);

		// Unknown and repeated keys out, a missing one after, two on.
		$this->assertSame(
			[
				'order' => [ 'paypal', 'stripe', 'bank' ],
				'on'    => [ 'paypal', 'stripe' ],
			],
			$clean
		);

		$this->assertSame( 'object', $field->type()->schema( $field )['type'] );

		$plain = $this->field( [ 'keep_order' => false ] );

		$this->assertSame( [ 'bank', 'stripe' ], $plain->type()->sanitize( [ 'bank', 'x', 'stripe' ], $plain ) );
	}

	/**
	 * The rows' keys, in order.
	 *
	 * @param string $html The field.
	 *
	 * @return string[]
	 */
	private function keys( string $html ): array {
		preg_match_all( '/<li class="field-kit__sortable-item[^"]*" data-key="([^"]+)"/', $html, $match );

		return $match[1];
	}
}
