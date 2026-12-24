<?php
/**
 * A repeater's rows as cards, folds that say what they hold, and two
 * controls in one box.
 *
 * @package SugarCommerce\Fields\Tests
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Nested;

use PHPUnit\Framework\TestCase;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;

/**
 * What a price's card is made of.
 */
final class CardRowsTest extends TestCase {

	/**
	 * A price's fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function fields(): array {
		return [
			'name'     => [
				'type'  => 'text',
				'label' => 'Name',
			],
			'amount'   => [
				'type'   => 'text',
				'label'  => 'Price',
				'joined' => 'interval',
			],
			'interval' => [
				'type'    => 'select',
				'label'   => 'How often it is paid',
				'options' => [
					''      => 'One-time',
					'month' => 'Monthly',
				],
			],
			'says'     => [
				'type'    => 'accordion',
				'label'   => 'Message',
				'summary' => [ '{message}' ],
				'none'    => 'None',
			],
			'message'  => [
				'type'  => 'textarea',
				'label' => 'Message to the buyer',
			],
			'key'      => [
				'type'   => 'accordion',
				'label'  => 'Licence key',
				'switch' => 'licensed',
			],
			'licensed' => [
				'type'  => 'toggle',
				'label' => 'Licence key',
			],
			'sites'    => [
				'type'  => 'number',
				'label' => 'Sites',
			],
		];
	}

	/**
	 * The repeater with some rows, drawn.
	 *
	 * @param array<int, array<string, mixed>> $rows   Its rows.
	 * @param array<string, mixed>             $config What else it is set up with.
	 *
	 * @return string
	 */
	private function draw( array $rows, array $config = [] ): string {
		$type  = ( new Registry() )->get( 'repeater' );
		$field = new Field(
			'prices',
			$type,
			array_merge(
				$type->defaults(),
				[
					'input_name' => 'prices',
					'label'      => 'Prices',
					'fields'     => self::fields(),
				],
				$config
			),
			$rows
		);

		return ( new Renderer() )->render( $field );
	}

	/**
	 * The rows drawn, without the blank a new one is cloned from.
	 *
	 * @param string $html The repeater.
	 *
	 * @return string
	 */
	private static function rows( string $html ): string {
		return (string) strstr( $html, '<template', true );
	}

	public function test_cards_say_how_many_go_on_a_line_and_never_fold_away(): void {
		$html = $this->draw(
			[ [ 'name' => 'Personal' ] ],
			[
				'layout'      => 'cards',
				'columns'     => 3,
				'collapsible' => true,
				'row_title'   => 'name',
			]
		);

		$this->assertStringContainsString( 'field-kit__repeater--cards field-kit__repeater--column', $html );
		$this->assertStringContainsString( '--fk-columns: 3', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater-toggle', $html );

		// Four unless it says, and nothing about it in any other layout.
		$this->assertStringContainsString( '--fk-columns: 4', $this->draw( [], [ 'layout' => 'cards' ] ) );
		$this->assertStringNotContainsString( '--fk-columns', $this->draw( [] ) );
	}

	public function test_a_joined_control_is_drawn_once_inside_the_other_box(): void {
		$html = self::rows( $this->draw( [
			[
				'amount'   => '19.00',
				'interval' => 'month',
			],
		] ) );

		$this->assertMatchesRegularExpression( '#<div class="field-kit__joined"><div class="field-kit__joined-control"><input[^>]*name="prices\[0\]\[amount\]"[^>]*value="19.00"[^>]*></div><div[^>]*data-field-key="interval"#', $html );

		// A field still: once, under its own name, with its value, and named
		// to a screen reader though its label is not drawn.
		$this->assertSame( 1, substr_count( $html, 'name="prices[0][interval]"' ) );
		$this->assertMatchesRegularExpression( '#<select[^>]*name="prices\[0\]\[interval\]"[^>]*aria-label="How often it is paid"|<select[^>]*aria-label="How often it is paid"[^>]*name="prices\[0\]\[interval\]"#', $html );
		$this->assertMatchesRegularExpression( '#<option value="month"[^>]*selected#', $html );
		$this->assertStringNotContainsString( '>How often it is paid<', $html );
	}

	public function test_a_fold_says_what_it_holds_and_starts_closed(): void {
		$html = self::rows( $this->draw( [ [ 'message' => 'Thanks!' ] ] ) );

		$this->assertMatchesRegularExpression( '#<span class="title">Message</span><span class="field-kit__repeater-fold-summary" data-summary="[^"]*\{message\}[^"]*" data-none="None"></span><span class="icon">#', $html );
		$this->assertStringContainsString( '<button aria-expanded="false"', $html );
		$this->assertStringNotContainsString( '<button aria-expanded="true"', $html );
	}

	public function test_a_fold_has_conditions_of_its_own(): void {
		$fields = self::fields();

		$this->assertStringNotContainsString( 'data-conditions', self::rows( $this->draw( [ [] ] ) ) );

		$fields['key']['show_when'] = [ 'interval' => '' ];

		$html = self::rows( $this->draw( [ [] ], [ 'fields' => $fields ] ) );

		$this->assertMatchesRegularExpression( '#field-kit__repeater-fold[^>]*data-field-key="key" data-conditions="[^"]*interval[^"]*"#', $html );
		$this->assertSame( 1, substr_count( $html, 'data-conditions' ) );
	}

	public function test_a_toggle_says_whether_its_fold_can_be_opened(): void {
		$fields = self::fields();
		$off    = self::rows( $this->draw( [ [ 'sites' => '3' ] ] ) );
		$on     = self::rows( $this->draw( [ [ 'licensed' => '1' ] ] ) );

		// The toggle is beside the button, once, and not in what is folded.
		$this->assertMatchesRegularExpression( '#aria-controls="prices_row0_key" type="button" disabled><span class="title">Licence key</span><span class="icon"></span></button></h4><div class="field-kit__repeater-fold-switch"><div[^>]*data-field-key="licensed"#', $off );
		$this->assertSame( 1, substr_count( $off, 'data-field-key="licensed"' ) );
		$this->assertMatchesRegularExpression( '#id="prices_row0_key" class="[^"]*field-kit__repeater-fold-panel" hidden><div[^>]*data-field-key="sites"#', $off );

		// On, it opens, and is open where nothing else says what it holds.
		$this->assertStringContainsString( '<button aria-expanded="true" class="privacy-settings-accordion-trigger" aria-controls="prices_row0_key" type="button">', $on );
		$this->assertMatchesRegularExpression( '#id="prices_row0_key" class="[^"]*field-kit__repeater-fold-panel"><div[^>]*data-field-key="sites"#', $on );

		// One that does say starts closed, as any other.
		$fields['key']['summary'] = [ '{sites} sites' ];

		$says = self::rows( $this->draw( [ [ 'licensed' => '1' ] ], [ 'fields' => $fields ] ) );

		$this->assertMatchesRegularExpression( '#<button aria-expanded="false"[^>]*aria-controls="prices_row0_key" type="button"><span class="title">Licence key</span><span class="field-kit__repeater-fold-summary"#', $says );
		$this->assertMatchesRegularExpression( '#id="prices_row0_key"[^>]* hidden>#', $says );
	}
}
