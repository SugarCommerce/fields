<?php
/**
 * Tabs inside a repeater's rows.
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
 * `tab` markers among a card row's fields draw segments across each row.
 */
final class RowTabsTest extends TestCase {

	/**
	 * A price's fields: a name above the tabs, two sets, a note under them.
	 *
	 * @param array<string, mixed> $files What the second marker says too.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function fields( array $files = [] ): array {
		return [
			'name'     => [
				'type' => 'text',
				'label' => 'Name',
			],
			'price'    => [
				'type' => 'tab',
				'label' => 'Price',
			],
			'amount'   => [
				'type' => 'text',
				'label' => 'Amount',
			],
			'gets'     => [
				'type' => 'tab',
				'label' => 'What buyers get',
				'description' => 'Sent after paying.',
			] + $files,
			'files'    => [
				'type' => 'text',
				'label' => 'Files',
			],
			'more'     => [
				'type' => 'accordion',
				'label' => 'Message',
			],
			'message'  => [
				'type' => 'textarea',
				'label' => 'Message after purchase',
			],
			'tabs_end' => [
				'type' => 'tab',
				'endpoint' => true,
			],
			'note'     => [
				'type' => 'text',
				'label' => 'Note',
			],
		];
	}

	/**
	 * The repeater with some rows, drawn.
	 *
	 * @param array<int, array<string, mixed>>    $rows   Its rows.
	 * @param array<string, array<string, mixed>> $fields Its fields.
	 *
	 * @return string
	 */
	private function draw( array $rows, array $fields ): string {
		return ( new Renderer() )->render( $this->field( $fields )->with_value( $rows ) );
	}

	/**
	 * The repeater.
	 *
	 * @param array<string, array<string, mixed>> $fields Its fields.
	 *
	 * @return Field
	 */
	private function field( array $fields ): Field {
		return new Field(
			'prices',
			( new Registry() )->get( 'repeater' ),
			[
				'label'      => 'Prices',
				'input_name' => 'prices',
				'direction'  => 'column',
				'fields'     => $fields,
			],
			null
		);
	}

	/**
	 * The id of the tab panel a control is in.
	 *
	 * @param string $html The repeater, drawn.
	 * @param string $name The control's name.
	 *
	 * @return string Its panel's id; empty for a control in none.
	 */
	private function panel_of( string $html, string $name ): string {
		$page = new \DOMDocument();
		@$page->loadHTML( '<meta charset="utf-8">' . $html );

		$query = new \DOMXPath( $page );
		$found = $query->query( '//*[@name="' . $name . '"]' );

		$this->assertSame( 1, $found->length, $name );

		return (string) $query->evaluate( 'string(//*[@name="' . $name . '"]/ancestor::*[@role="tabpanel"]/@id)' );
	}

	/**
	 * Every row, and the template, has the segments, each set's fields in
	 * its own panel, and ids no other row has.
	 *
	 * @return void
	 */
	public function test_tab_markers_draw_segments_in_every_row(): void {
		$html = $this->draw( [ [ 'name' => 'Personal' ], [ 'name' => 'Pro' ] ], self::fields() );

		$this->assertSame( 3, substr_count( $html, 'field-kit__panel-tabs--switch' ), 'two rows and the template' );

		foreach ( [ 'row0', 'row1', 'row-1' ] as $row ) {
			$this->assertSame( 1, substr_count( $html, 'id="prices_' . $row . '-tab-price"' ) );
			$this->assertSame( 1, substr_count( $html, 'id="prices_' . $row . '-panel-gets"' ) );
		}

		$this->assertSame( 'prices_row0-panel-price', $this->panel_of( $html, 'prices[0][amount]' ) );
		$this->assertSame( 'prices_row0-panel-gets', $this->panel_of( $html, 'prices[0][files]' ) );
		$this->assertSame( 'prices_row1-panel-gets', $this->panel_of( $html, 'prices[1][files]' ) );
		$this->assertStringContainsString( 'Sent after paying.', $html );
		$this->assertStringContainsString( 'aria-controls="prices_row0-panel-gets"', $html );
	}

	/**
	 * What comes before the first marker is above the segments, what
	 * follows the endpoint under them, and a fold still folds in its set.
	 *
	 * @return void
	 */
	public function test_fields_around_the_tabs_stay_outside_them(): void {
		$html  = $this->draw( [ [ 'name' => 'Personal' ] ], self::fields() );
		$strip = (int) strpos( $html, 'data-tabs="prices_row0"' );

		$this->assertSame( '', $this->panel_of( $html, 'prices[0][name]' ) );
		$this->assertSame( '', $this->panel_of( $html, 'prices[0][note]' ) );
		$this->assertLessThan( $strip, (int) strpos( $html, 'name="prices[0][name]"' ) );
		$this->assertGreaterThan( $strip, (int) strpos( $html, 'name="prices[0][note]"' ) );

		// The fold is in the set it was written in, and its field in both.
		$this->assertSame( 'prices_row0-panel-gets', $this->panel_of( $html, 'prices[0][message]' ) );
		$this->assertStringContainsString( 'id="prices_row0_more" class="field-kit__accordion-panel field-kit__repeater-fold-panel"', $html );
	}

	/**
	 * The set marked `selected` is the one open first, in every row.
	 *
	 * @return void
	 */
	public function test_the_marked_set_is_open_first(): void {
		$first  = $this->draw( [ [ 'name' => 'Personal' ] ], self::fields() );
		$second = $this->draw( [ [ 'name' => 'Personal' ] ], self::fields( [ 'selected' => true ] ) );

		$this->assertMatchesRegularExpression( '/id="prices_row0-tab-price"[^>]*aria-selected="true"/', $first );
		$this->assertMatchesRegularExpression( '/id="prices_row0-tab-gets"[^>]*aria-selected="true"/', $second );
	}

	/**
	 * One marker is no set of tabs: its fields are drawn as they were.
	 *
	 * @return void
	 */
	public function test_one_marker_is_ignored(): void {
		$fields = self::fields();

		unset( $fields['gets'], $fields['tabs_end'] );

		$html = $this->draw( [ [ 'name' => 'Personal' ] ], $fields );

		$this->assertStringNotContainsString( 'field-kit__panel-tabs', $html );
		$this->assertStringContainsString( 'name="prices[0][amount]"', $html );
	}

	/**
	 * A marker is no value, and every set's fields are saved.
	 *
	 * @return void
	 */
	public function test_every_set_is_saved_and_no_marker(): void {
		$field = $this->field( self::fields() );
		$saved = $field->type()->sanitize( [
			[
				'name' => 'Pro',
				'price' => 'x',
				'amount' => '49',
				'files' => 'a.zip',
				'message' => 'Hi',
				'note' => 'n',
			],
		], $field );

		$this->assertSame( [
			[
				'name' => 'Pro',
				'amount' => '49',
				'files' => 'a.zip',
				'message' => 'Hi',
				'note' => 'n',
			],
		], $saved );
	}
}
