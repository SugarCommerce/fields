<?php
/**
 * Repeater layout tests.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Nested;

use SugarCommerce\Fields\Context\ArrayContext;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Icons\Glyphs;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * The table repeater is the one field in the kit whose markup has to satisfy
 * something other than the renderer: a table's own column algorithm. Every
 * row has to carry exactly as many cells as the header does, and so does the
 * template the script clones — a row one cell short does not fail, it shifts
 * every column after it and the table silently stops meaning anything.
 *
 * Two of these guard mistakes already made. The template is emitted inside
 * the <table> because a <tr> inside a <template> inside a <div> is discarded
 * by the HTML parser — template content parses in the context the template
 * appears in — so the row to clone was simply absent and "Add row" did
 * nothing. And the row cannot be laid out as a flex container, which is what
 * it inherited from the stacked layout: a <tr> set to display:flex leaves the
 * table's column geometry entirely and its cells stop lining up under the
 * headers at all.
 */
final class RepeaterTest extends TestCase {

	/**
	 * The sub-fields every repeater here repeats.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private const SUB_FIELDS = [
		'country' => [
			'type' => 'text',
			'label' => 'Country',
		],
		'rate'    => [
			'type' => 'number',
			'label' => 'Rate',
		],
		'kind'    => [
			'type'    => 'select',
			'label'   => 'Kind',
			'options' => [
				'flat' => 'Flat',
				'percent' => 'Percent',
			],
		],
	];

	/**
	 * Render a repeater.
	 *
	 * @param string                     $layout Layout to use.
	 * @param array<int, array<string, mixed>> $value  Stored rows.
	 *
	 * @return string
	 */
	private function render( string $layout, array $value = [] ): string {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'      => 'Rates',
				'input_name' => 'rates',
				'layout'     => $layout,
				'fields'     => self::SUB_FIELDS,
			],
			null
		);

		return ( new Renderer() )->render( $field->with_value( $value ) );
	}

	/**
	 * Count the cells in one row of markup.
	 *
	 * @param string $row A single <tr>…</tr>.
	 *
	 * @return int
	 */
	private function cells( string $row ): int {
		return preg_match_all( '/<t[dh][\s>]/', $row );
	}

	/**
	 * Pull out every <tr> in the order it appears.
	 *
	 * @param string $html Rendered markup.
	 *
	 * @return string[]
	 */
	private function rows( string $html ): array {
		preg_match_all( '/<tr\b.*?<\/tr>/s', $html, $matches );

		return $matches[0];
	}

	/**
	 * A table repeater renders a list table.
	 */
	public function test_a_table_repeater_renders_a_list_table(): void {
		$html = $this->render( 'table' );

		$this->assertStringContainsString( 'field-kit__repeater--table', $html );
		$this->assertStringContainsString( 'widefat striped', $html );
		$this->assertStringContainsString( '<thead>', $html );

		// Not core's list-table class: under 782px it prints each cell's
		// column name over the control in it.
		$this->assertStringNotContainsString( 'wp-list-table', $html );
	}

	/**
	 * Every column has a header, and the actions column has one too.
	 *
	 * Not a <th> for the actions — it is not a column of data and naming it
	 * in every row announcement is noise — but a cell all the same, or the
	 * header is one short of the rows beneath it.
	 */
	public function test_the_header_names_every_sub_field(): void {
		$html   = $this->render( 'table' );
		$header = $this->rows( $html )[0];

		foreach ( [ 'Country', 'Rate', 'Kind' ] as $label ) {
			$this->assertStringContainsString(
				sprintf( '>%s</th>', $label ),
				$header,
				sprintf( '%s has no column header.', $label )
			);
		}

		$this->assertSame( count( self::SUB_FIELDS ) + 1, $this->cells( $header ) );
	}

	/**
	 * A stored row carries exactly as many cells as the header.
	 */
	public function test_a_row_has_one_cell_per_column(): void {
		$html = $this->render(
			'table',
			[
				[
					'country' => 'IE',
					'rate' => 23,
					'kind' => 'percent',
				],
				[
					'country' => 'GB',
					'rate' => 20,
					'kind' => 'percent',
				],
			]
		);

		$rows = $this->rows( $html );

		// Header, two stored rows, the empty state and the template's row.
		$this->assertCount( 5, $rows );

		$expected = $this->cells( $rows[0] );

		foreach ( array_slice( $rows, 1 ) as $index => $row ) {
			// The empty state is deliberately one cell spanning the lot.
			if ( str_contains( $row, 'no-items' ) ) {
				continue;
			}

			$this->assertSame(
				$expected,
				$this->cells( $row ),
				sprintf( 'Row %d does not have one cell per column.', $index + 1 )
			);
		}
	}

	/**
	 * The template's row matches too, since the script clones it.
	 *
	 * And it is inside the table: a <tr> in a <template> in a <div> is thrown
	 * away by the parser, so the row to clone would not be there at all.
	 */
	public function test_the_template_is_inside_the_table_and_matches(): void {
		$html = $this->render( 'table' );

		$this->assertMatchesRegularExpression(
			'/<table[^>]*>.*<template[^>]*field-kit__repeater-template/s',
			$html,
			'The template is outside the table; its row will be discarded.'
		);

		$rows = $this->rows( $html );

		$this->assertSame( $this->cells( $rows[0] ), $this->cells( end( $rows ) ) );
	}

	/**
	 * An empty table says so inside itself.
	 *
	 * A message printed under the table leaves a row of column headings
	 * sitting over nothing, which reads as a table that failed to load rather
	 * than one with nothing in it yet. core writes `<tr class="no-items">`
	 * with a cell spanning every column, and so does this.
	 */
	public function test_an_empty_table_says_so_in_a_row_of_its_own(): void {
		$html = $this->render( 'table' );

		$this->assertMatchesRegularExpression(
			'/<table[^>]*>[\s\S]*<tr class="no-items">[\s\S]*<\/table>/',
			$html,
			'The empty state is outside the table.'
		);

		$this->assertStringContainsString(
			sprintf( 'colspan="%d"', count( self::SUB_FIELDS ) + 1 ),
			$html,
			'The empty state does not span every column.'
		);

		// Present but hidden once there are rows, so the script has something
		// to show again when the last one is removed.
		$this->assertStringContainsString(
			'field-kit__repeater-empty" hidden',
			$this->render( 'table', [ [ 'country' => 'IE' ] ] )
		);
	}

	/**
	 * The empty state can be worded by the caller.
	 */
	public function test_the_empty_state_can_be_worded(): void {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'       => 'Rates',
				'input_name'  => 'rates',
				'layout'      => 'table',
				'empty_label' => 'No tax rates yet.',
				'fields'      => self::SUB_FIELDS,
			],
			null
		);

		$this->assertStringContainsString( 'No tax rates yet.', ( new Renderer() )->render( $field ) );
	}

	/**
	 * And in the stacked layout too.
	 *
	 * Only the table used the caller's words. A stacked repeater printed
	 * "No rows yet." whatever it was given, so a list of features and a list
	 * of files both called themselves rows.
	 */
	public function test_the_stacked_empty_state_can_be_worded(): void {
		$field = new Field(
			'features',
			( new Registry() )->get( 'repeater' ),
			[
				'label'       => 'Features',
				'input_name'  => 'features',
				'empty_label' => 'No features listed.',
				'fields'      => self::SUB_FIELDS,
			],
			null
		);

		$html = ( new Renderer() )->render( $field );

		$this->assertStringContainsString( 'No features listed.', $html );
		$this->assertStringNotContainsString( 'No rows yet.', $html );
	}

	/**
	 * A sub-field draws no label of its own; the column header is the label.
	 *
	 * Three rows of "Country" down the left of a table is the thing the table
	 * layout exists to stop.
	 */
	public function test_a_cell_draws_no_visible_label(): void {
		$html = $this->render( 'table', [ [ 'country' => 'IE' ] ] );
		$body = $this->rows( $html )[1];

		$this->assertStringNotContainsString( '<label', $body );
		$this->assertStringContainsString( 'data-colname="Country"', $body );
	}

	/**
	 * The stacked layout is still a list of list items.
	 */
	public function test_the_stacked_layout_is_a_list(): void {
		$html = $this->render( 'stacked', [ [ 'country' => 'IE' ] ] );

		$this->assertStringContainsString( '<ol class="field-kit__repeater-rows"', $html );
		$this->assertStringContainsString( '<li class="field-kit__repeater-row"', $html );
		$this->assertStringNotContainsString( '<table', $html );
	}

	/**
	 * Both layouts share the class the script addresses rows by.
	 *
	 * Which is why the stacked layout's appearance cannot be attached to it —
	 * see the stylesheet test that holds that line.
	 */
	public function test_both_layouts_share_the_row_class(): void {
		foreach ( [ 'table', 'stacked' ] as $layout ) {
			$this->assertStringContainsString(
				'class="field-kit__repeater-row"',
				$this->render( $layout, [ [ 'country' => 'IE' ] ] ),
				sprintf( 'The %s layout does not mark its rows.', $layout )
			);
		}
	}

	/**
	 * The files type is a repeater with its columns already decided.
	 *
	 * Every consumer that wanted a list of downloadable files wrote the same
	 * two columns, so they are the defaults. The file column is `file_url`
	 * rather than `file`: the URL stays visible and editable beside the media
	 * button, which is the only way to express a file hosted somewhere the
	 * media library does not know about.
	 */
	public function test_the_files_type_brings_its_own_columns(): void {
		$html = $this->through_a_set( [
			'downloads' => [
				'type' => 'files',
				'label' => 'Files',
			],
		] );

		$this->assertStringContainsString( 'field-kit__repeater--table', $html, 'A files field is not a table.' );
		$this->assertStringContainsString( '>Name</th>', $html );
		$this->assertStringContainsString( '>File</th>', $html );

		// The URL is a control, not just a picker result.
		$this->assertStringContainsString( 'field-kit__media--file_url', $html );
		$this->assertStringContainsString( 'field-kit__media-choose', $html );

		$this->assertStringContainsString( 'Add file', $html );
		$this->assertStringContainsString( 'No files yet.', $html );
	}

	/**
	 * Its columns are defaults, not fixtures.
	 *
	 * A caller wanting a third column — a download limit, an expiry — should
	 * not have to give up the layout and the wording to get it.
	 */
	public function test_the_files_columns_can_be_replaced(): void {
		$html = $this->through_a_set(
			[
				'downloads' => [
					'type'   => 'files',
					'label'  => 'Files',
					'fields' => [
						'file'  => [
							'type' => 'file_url',
							'label' => 'File',
						],
						'limit' => [
							'type' => 'number',
							'label' => 'Downloads',
						],
					],
				],
			]
		);

		$this->assertStringContainsString( '>Downloads</th>', $html );
		$this->assertStringNotContainsString( '>Name</th>', $html );

		// Still a table, still worded for files.
		$this->assertStringContainsString( 'field-kit__repeater--table', $html );
		$this->assertStringContainsString( 'Add file', $html );
	}

	/**
	 * Both layouts reorder from one handle rather than a pair of chevrons.
	 *
	 * The chevrons were two controls doing one job and cost a click per
	 * position; the handle is also what makes the row draggable at all.
	 *
	 * @return void
	 */
	public function test_a_row_reorders_from_a_drag_handle(): void {
		foreach ( [ 'stacked', 'table' ] as $layout ) {
			$html = $this->render( $layout, [ [ 'country' => 'IE' ], [ 'country' => 'GB' ] ] );

			$this->assertStringContainsString( 'field-kit__drag-handle', $html, $layout );
			$this->assertStringContainsString( Glyphs::get( 'drag' ), $html, $layout );
			$this->assertStringNotContainsString( 'data-action="move-up"', $html, $layout );
			$this->assertStringNotContainsString( 'data-action="move-down"', $html, $layout );
		}
	}

	/**
	 * The handle is reachable and operable without a pointer.
	 *
	 * A span with a grab cursor would look identical and leave the list
	 * unorderable for anyone using a keyboard.
	 *
	 * @return void
	 */
	public function test_the_handle_is_a_button_that_announces_its_position(): void {
		$html = $this->render( 'stacked', [ [ 'country' => 'IE' ], [ 'country' => 'GB' ] ] );

		$this->assertMatchesRegularExpression(
			'/<button[^>]*class="[^"]*field-kit__drag-handle/',
			$html
		);
		$this->assertStringContainsString( 'aria-keyshortcuts="ArrowUp ArrowDown"', $html );
		$this->assertStringContainsString( '1 of 2', $html );
		$this->assertStringContainsString( '2 of 2', $html );
	}

	/**
	 * The script rewrites the position after a move, from this template.
	 *
	 * Without it the announced position goes stale the moment a row is
	 * dragged, and the handle reports where the row used to be.
	 *
	 * @return void
	 */
	public function test_the_handle_carries_a_template_for_the_script(): void {
		$html = $this->render( 'stacked', [ [ 'country' => 'IE' ] ] );

		$this->assertStringContainsString( 'data-label-template', $html );
		$this->assertStringContainsString( '{position}', $html );
		$this->assertStringContainsString( '{total}', $html );
	}

	/**
	 * Removing a row is still its own control, and says what it does.
	 *
	 * A cross beside the control that folds a row away reads as the same
	 * thing, and one of the two destroys the row.
	 *
	 * @return void
	 */
	public function test_a_row_can_still_be_removed(): void {
		$html = $this->render( 'stacked', [ [ 'country' => 'IE' ] ] );

		$this->assertStringContainsString( 'data-action="remove"', $html );
		$this->assertStringContainsString( 'aria-label="Remove — Row 1 of 1">' . Glyphs::get( 'trash' ) . '</button>', $html );
		$this->assertStringNotContainsString( Glyphs::get( 'close' ), $html );
	}

	/**
	 * A width is a class on the wrapper, so two fields share a line.
	 *
	 * @return void
	 */
	public function test_a_width_reaches_the_field_wrapper(): void {
		$html = $this->through_a_set(
			[
				'amount'     => [
					'type' => 'number',
					'label' => 'Amount',
					'width' => 'half',
				],
				'compare_at' => [
					'type' => 'number',
					'label' => 'Compare at',
					'width' => 'half',
				],
			]
		);

		$this->assertSame( 2, substr_count( $html, 'field-kit__field--half' ) );
	}

	/**
	 * An unrecognised width is inert rather than emitting a dead class.
	 *
	 * A class no stylesheet defines renders full width, which reads as the
	 * key having been ignored -- so it is, explicitly.
	 *
	 * @return void
	 */
	public function test_an_unknown_width_emits_no_class(): void {
		$html = $this->through_a_set(
			[
				'amount' => [
					'type' => 'number',
					'label' => 'Amount',
					'width' => 'two-fifths',
				],
			]
		);

		$this->assertStringNotContainsString( 'two-fifths', $html );
		$this->assertStringContainsString( 'field-kit__field--number', $html );
	}

	/**
	 * The kit does not warn about configuration it put there itself.
	 *
	 * A repeater sets `inline` on every child it builds. It was declared by
	 * FileType alone, so a row of a text, a number and a select reported
	 * three keys nothing reads -- from the caller's side, three complaints
	 * about a key the caller never wrote.
	 *
	 * @return void
	 */
	public function test_a_row_reports_no_unknown_keys(): void {
		$registry = new Registry();
		$type     = $registry->get( 'repeater' );

		$owner = new Field(
			'rates',
			$type,
			[
				'label' => 'Rates',
				'input_name' => 'rates',
				'fields' => self::SUB_FIELDS,
			],
			null
		);

		// The children as the repeater builds them, which is where the extras
		// it adds to every row are merged in.
		$child = new \ReflectionMethod( $type, 'child' );

		$unknown = [];

		foreach ( $owner->sub_fields() as $key => $config ) {
			$built = $child->invoke( $type, $owner, (string) $key, (array) $config, null, 'rates[0]', 'row0' );

			$this->assertNotNull( $built, (string) $key );

			$unknown = array_merge( $unknown, $built->unknown_keys() );
		}

		$this->assertSame( [], array_values( array_unique( $unknown ) ) );
	}

	/**
	 * A collapsible row folds to a header naming itself.
	 *
	 * @return void
	 */
	public function test_a_collapsible_row_is_titled_by_one_of_its_fields(): void {
		$html = $this->collapsible( [ [ 'country' => 'Ireland' ], [ 'country' => 'Britain' ] ] );

		$this->assertStringContainsString( 'field-kit__repeater--collapsible', $html );
		$this->assertStringContainsString( 'data-row-title="country"', $html );
		$this->assertStringContainsString( '>Ireland<', $html );
		$this->assertStringContainsString( '>Britain<', $html );
		// Three: the two rows, and the blank template the script clones.
		$this->assertSame( 3, substr_count( $html, 'field-kit__repeater-toggle' ) );
	}

	/**
	 * A row with nothing in it is drawn open whatever `collapsed` says.
	 *
	 * The template the script clones is rendered from an empty row, so a
	 * collapsed template would hand every newly added row to somebody with
	 * its fields already folded away.
	 *
	 * @return void
	 */
	public function test_an_empty_row_is_never_drawn_closed(): void {
		$html = $this->collapsible( [ [ 'country' => 'Ireland' ], [ 'country' => '' ] ] );

		$this->assertSame( 1, substr_count( $html, 'is-closed' ) );
		$this->assertSame( 1, substr_count( $html, 'aria-expanded="false"' ) );
	}

	/**
	 * An untitled row still has something to click.
	 *
	 * @return void
	 */
	public function test_an_untitled_row_falls_back_to_its_position(): void {
		$html = $this->collapsible( [ [ 'country' => '' ] ] );

		$this->assertStringContainsString( 'data-fallback="Row 1"', $html );
		$this->assertStringContainsString( '>Row 1<', $html );
	}

	/**
	 * Collapsing is for cards. A table row that folded away would leave its
	 * cells out of the table's column geometry entirely.
	 *
	 * @return void
	 */
	public function test_a_table_repeater_never_collapses(): void {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'       => 'Rates',
				'input_name'  => 'rates',
				'layout'      => 'table',
				'collapsible' => true,
				'row_title'   => 'country',
				'fields'      => self::SUB_FIELDS,
			],
			null
		);

		$html = ( new Renderer() )->render( $field->with_value( [ [ 'country' => 'IE' ] ] ) );

		$this->assertStringNotContainsString( 'field-kit__repeater-toggle', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater--collapsible', $html );
	}

	/**
	 * A row with nothing to be called by uses the field's own words for it.
	 *
	 * "Row 1" is a position, not a name. A new price tier is a "New price"
	 * until it has one -- in the header of a saved row left unnamed, in the
	 * template a new row is cloned from, and in what the script falls back
	 * to when a title is cleared again.
	 */
	public function test_an_untitled_row_can_be_named_by_the_field(): void {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'              => 'Rates',
				'input_name'         => 'rates',
				'collapsible'        => true,
				'row_title'          => 'country',
				'row_title_fallback' => 'New rate',
				'fields'             => self::SUB_FIELDS,
			],
			null
		);

		$html = ( new Renderer() )->render( $field->with_value( [ [ 'country' => 'IE' ], [ 'country' => '' ] ] ) );

		// A named row is still called by its name.
		$this->assertMatchesRegularExpression( '/field-kit__repeater-title[^>]*>IE</', $html );

		// An unnamed one, and the template, by the fallback -- shown, and
		// handed to the script.
		$this->assertMatchesRegularExpression( '/field-kit__repeater-title[^>]*>New rate</', $html );
		$this->assertStringContainsString( 'data-fallback="New rate"', $html );

		// No header falls back to a position. (The row's place in the list
		// is still announced -- "Row 2 of 2" -- which is a different thing
		// and is left as it is.)
		$this->assertDoesNotMatchRegularExpression( '/field-kit__repeater-title[^>]*>Row /', $html );
		$this->assertStringNotContainsString( 'data-fallback="Row ', $html );
	}

	/**
	 * A closed row says what it holds after its name.
	 *
	 * The parts are handed to the script, normalised -- a bare template is
	 * a part with one template and no condition, and `when` takes
	 * show_when's shapes -- and each row has an empty place for the script
	 * to write them in, which the toggle names as well as the title.
	 */
	public function test_a_summary_is_handed_to_the_script_with_a_place_in_each_row(): void {
		$html = $this->summarised(
			[
				'{rate}',
				[
					'text' => [ '{kind|lower}', 'Flat' ],
					'when' => [ 'country' => 'IE' ],
				],
				[ 'text' => '' ],
				42,
			]
		);

		preg_match( '/data-row-summary="([^"]*)"/', $html, $match );

		$this->assertNotEmpty( $match, 'The parts are not on the repeater.' );
		$this->assertSame(
			[
				[
					'text' => [ '{rate}' ],
					'when' => [],
				],
				[
					'text' => [ '{kind|lower}', 'Flat' ],
					'when' => [
						[
							'field'    => 'country',
							'operator' => '=',
							'value'    => 'IE',
						],
					],
				],
			],
			json_decode( html_entity_decode( $match[1] ), true )
		);

		$this->assertMatchesRegularExpression(
			'#<span class="field-kit__repeater-heading"><span class="field-kit__repeater-title" id="rates_row0_title"[^>]*>IE</span>' .
			'<span class="field-kit__repeater-summary" id="rates_row0_summary"></span></span>#',
			$html
		);
		$this->assertStringContainsString( 'aria-describedby="rates_row0_title rates_row0_summary"', $html );
	}

	/**
	 * The handle's picture can go; the handle stays, for the keyboard.
	 */
	public function test_the_drag_icon_can_be_left_out(): void {
		$rows = [ [ 'country' => 'IE' ] ];
		$html = $this->collapsible( $rows, [ 'drag_icon' => false ] );

		$this->assertStringContainsString( 'field-kit__repeater--no-drag-icon', $html );
		$this->assertStringContainsString( 'aria-label="Reorder row, 1 of 1"', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater--no-drag-icon', $this->collapsible( $rows ) );
	}

	/**
	 * Without a summary a row's header is what it was.
	 */
	public function test_a_row_without_a_summary_is_drawn_as_before(): void {
		$html = $this->collapsible( [ [ 'country' => 'IE' ] ] );

		$this->assertStringNotContainsString( 'field-kit__repeater-heading', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater-summary', $html );
		$this->assertStringNotContainsString( 'data-row-summary', $html );
		$this->assertStringContainsString( 'aria-describedby="rates_row0_title"', $html );
	}

	/**
	 * A row that does not fold has no closed state to summarise.
	 */
	public function test_a_summary_needs_a_collapsible_row(): void {
		$html = $this->summarised( [ '{rate}' ], false );

		$this->assertStringNotContainsString( 'data-row-summary', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater-summary', $html );
	}

	/**
	 * Render a repeater with a summary.
	 *
	 * @param array<int, mixed> $summary     The `summary` config.
	 * @param bool              $collapsible Whether its rows fold.
	 *
	 * @return string
	 */
	private function summarised( array $summary, bool $collapsible = true ): string {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'       => 'Rates',
				'input_name'  => 'rates',
				'collapsible' => $collapsible,
				'row_title'   => 'country',
				'summary'     => $summary,
				'fields'      => self::SUB_FIELDS,
			],
			null
		);

		return ( new Renderer() )->render( $field->with_value( [ [ 'country' => 'IE' ] ] ) );
	}

	/**
	 * A row of a list with its extras: a switch in the heading, a pill
	 * previewing it, and a Remove only where it is not locked.
	 *
	 * @param array<string, mixed> $config Over the usual ones.
	 * @param array<int, mixed>    $value  Stored rows.
	 *
	 * @return string
	 */
	private function extras( array $config, array $value ): string {
		$field = new Field(
			'badges',
			( new Registry() )->get( 'repeater' ),
			$config + [
				'label'       => 'Badges',
				'input_name'  => 'badges',
				'collapsible' => true,
				'row_title'   => 'name',
				'fields'      => [
					'name'   => [
						'type' => 'text',
						'label' => 'Name',
					],
					'on'     => [
						'type' => 'toggle',
						'label' => 'On',
					],
					'locked' => [ 'type' => 'hidden' ],
				],
			],
			null
		);

		return ( new Renderer() )->render( $field->with_value( $value ) );
	}

	/**
	 * `row_switch`: the toggle is drawn in the row's heading, once, and not
	 * among its fields; without it, it stays with the rest.
	 */
	public function test_a_row_switch_is_drawn_in_the_heading(): void {
		$html = $this->extras( [ 'row_switch' => 'on' ], [
			[
				'name' => 'Sale',
				'on' => 1,
			],
		] );

		$this->assertMatchesRegularExpression( '#<div class="field-kit__repeater-header">.*<span class="field-kit__repeater-switch">.*name="badges\[0\]\[on\]".*</span><span class="field-kit__repeater-actions">#s', $html );
		$this->assertSame( 1, substr_count( preg_replace( '#<template.*</template>#s', '', $html ), 'role="switch"' ), 'One switch for the one row.' );
		$this->assertDoesNotMatchRegularExpression( '#<div class="field-kit__repeater-fields">((?!</li>).)*badges\[0\]\[on\]#s', $html );

		$plain = $this->extras( [], [
			[
				'name' => 'Sale',
				'on' => 1,
			],
		] );

		$this->assertStringNotContainsString( 'field-kit__repeater-switch', $plain );
		$this->assertMatchesRegularExpression( '#<div class="field-kit__repeater-fields">((?!</li>).)*badges\[0\]\[on\]#s', $plain );
	}

	/**
	 * `row_link`: a row it gives an address for has a link in its heading;
	 * one it gives none for, and the template, have not.
	 */
	public function test_a_row_can_link_to_what_it_stands_for(): void {
		$rows = [
			[ 'name' => 'Sale' ],
			[ 'name' => 'New' ],
		];
		$html = $this->extras(
			[
				'row_link' => static fn( array $row ): array => match ( $row['name'] ) {
					'Sale'  => [
						'url'   => 'https://example.test/?a=1&b=2',
						'label' => 'Write <it>',
					],
					default => [],
				},
			],
			$rows
		);

		$this->assertSame( 1, substr_count( $html, 'field-kit__repeater-link' ) );
		$this->assertMatchesRegularExpression( '#<div class="field-kit__repeater-header">((?!</div>).)*Sale.*<a class="field-kit__repeater-link" href="https://example\.test/[^"]*" target="_blank" rel="noopener">Write &lt;it&gt;#s', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater-link', $this->extras( [], $rows ) );
	}

	/**
	 * `row_lock`: a row whose lock field holds something has no Remove; the
	 * others, and the template a new row is made from, keep theirs.
	 */
	public function test_a_locked_row_cannot_be_removed(): void {
		$html = $this->extras(
			[ 'row_lock' => 'locked' ],
			[
				[
					'name' => 'Sale',
					'locked' => '1',
				],
				[
					'name' => 'Mine',
					'locked' => '',
				],
			]
		);

		preg_match_all( '#<li class="field-kit__repeater-row[^"]*" data-index="(-?\d+)">.*?</li>#s', $html, $rows, PREG_SET_ORDER );

		$removes = [];
		$spaces  = [];

		foreach ( $rows as $row ) {
			$removes[ $row[1] ] = str_contains( $row[0], 'class="button-link field-kit__repeater-remove"' );
			$spaces[ $row[1] ]  = str_contains( $row[0], 'field-kit__repeater-remove-space' );
		}

		$this->assertFalse( $removes['0'], 'A locked row has no Remove.' );
		$this->assertTrue( $spaces['0'], 'It keeps the room, so the rows line up.' );
		$this->assertTrue( $removes['1'] );
		$this->assertFalse( $spaces['1'] );
		$this->assertTrue( $removes['-1'], 'A new row can be removed.' );
	}

	/**
	 * `placeholders`: a field's placeholder is another of its row's
	 * values, row by row; with none, the field's own.
	 */
	public function test_a_placeholder_can_come_from_the_row(): void {
		$html = $this->extras(
			[ 'placeholders' => [ 'name' => 'locked' ] ],
			[
				[ 'locked' => 'Sale' ],
				[ 'locked' => '' ],
			]
		);

		$this->assertMatchesRegularExpression( '#name="badges\[0\]\[name\]"[^>]*placeholder="Sale"|placeholder="Sale"[^>]*name="badges\[0\]\[name\]"#', $html );
		$this->assertDoesNotMatchRegularExpression( '#<input[^>]*name="badges\[1\]\[name\]"[^>]*placeholder=#', $html );
	}

	/**
	 * `preview`: handed to the script as summary is, with a place for the
	 * pill after each row's title.
	 */
	public function test_a_preview_has_a_place_in_each_row(): void {
		$html = $this->extras( [ 'preview' => [ '{name}' ] ], [ [ 'name' => 'Sale' ] ] );

		preg_match( '/data-row-preview="([^"]*)"/', $html, $match );

		$this->assertSame(
			[
				[
					'text' => [ '{name}' ],
					'when' => [],
				],
			],
			json_decode( html_entity_decode( $match[1] ?? '' ), true )
		);
		$this->assertMatchesRegularExpression( '#<span class="field-kit__repeater-heading"><span class="field-kit__repeater-title"[^>]*>Sale</span><span class="field-kit__repeater-preview" aria-hidden="true"></span></span>#', $html );
		$this->assertStringNotContainsString( 'field-kit__repeater-preview', $this->extras( [], [ [ 'name' => 'Sale' ] ] ) );
	}

	/**
	 * `prepare_rows`: the rows drawn are the callback's, from those stored.
	 */
	public function test_prepare_rows_makes_the_rows_drawn(): void {
		$html = $this->extras(
			[
				'prepare_rows' => static fn( array $rows ): array => array_merge( $rows, [ [ 'name' => 'Added' ], 'not a row' ] ),
			],
			[ [ 'name' => 'Stored' ] ]
		);

		$this->assertMatchesRegularExpression( '#data-index="0">.*>Stored</span>.*data-index="1">.*>Added</span>#s', $html );
		$this->assertStringNotContainsString( 'data-index="2"', $html );
	}

	/**
	 * Without one, a row is still called by its position.
	 */
	public function test_an_untitled_row_is_otherwise_its_position(): void {
		$html = $this->collapsible( [ [ 'country' => '' ] ] );

		$this->assertMatchesRegularExpression( '/field-kit__repeater-title[^>]*>Row 1</', $html );
	}

	/**
	 * Render a collapsible repeater.
	 *
	 * @param array<int, array<string, mixed>> $value Stored rows.
	 * @param array<string, mixed> $more More of its configuration.
	 *
	 * @return string
	 */
	private function collapsible( array $value, array $more = [] ): string {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'       => 'Rates',
				'input_name'  => 'rates',
				'collapsible' => true,
				'row_title'   => 'country',
				'fields'      => self::SUB_FIELDS,
			] + $more,
			null
		);

		return ( new Renderer() )->render( $field->with_value( $value ) );
	}

	/**
	 * Render a field through a set, which is where type defaults are applied.
	 *
	 * Building a Field directly skips them — the merge happens in FieldSet —
	 * so a test that did that would assert on a files field with no columns
	 * and pass for the wrong reason.
	 *
	 * @param array<string, array<string, mixed>> $fields Field configuration.
	 *
	 * @return string
	 */
	private function through_a_set( array $fields ): string {
		return ( new FieldSet( $fields, new ArrayContext( [] ), '' ) )->render();
	}

	/**
	 * Sanitize rows through the repeater.
	 *
	 * @param mixed                $value  Submitted rows.
	 * @param array<string, mixed> $config Extra configuration.
	 * @param mixed                $stored What the field already holds.
	 *
	 * @return array
	 */
	private function sanitize( mixed $value, array $config = [], mixed $stored = null ): array {
		$registry = new Registry();
		$field    = new Field(
			'rates',
			$registry->get( 'repeater' ),
			array_merge( [
				'input_name' => 'rates',
				'fields' => self::SUB_FIELDS,
			], $config ),
			null
		);

		return $registry->get( 'repeater' )->sanitize( $value, $field->with_value( $stored ) );
	}

	/**
	 * max_rows is enforced on save, not only in the browser.
	 */
	public function test_max_rows_is_enforced_on_save(): void {
		$rows = [];

		for ( $i = 0; $i < 5; $i++ ) {
			$rows[] = [ 'country' => 'C' . $i ];
		}

		$clean = $this->sanitize( $rows, [ 'max_rows' => 2 ] );

		$this->assertCount( 2, $clean );
		$this->assertSame( 'C0', $clean[0]['country'] );
		$this->assertSame( 'C1', $clean[1]['country'] );
	}

	/**
	 * A row's fields see what that row already holds.
	 *
	 * A licence posts its mask back rather than the key, and its sanitizer
	 * keeps the stored key in that case. Inside a repeater the child was built
	 * with nothing behind it, so every save wiped every licence.
	 */
	public function test_a_nested_licence_keeps_its_stored_key(): void {
		$clean = $this->sanitize(
			[
				[
					'name' => 'Pro',
					'key' => 'abcd********',
				],
				[
					'name' => 'Team',
					'key' => 'fresh-key-typed',
				],
			],
			[
				'fields' => [
					'name' => [ 'type' => 'text' ],
					'key'  => [ 'type' => 'license' ],
				],
			],
			[
				[
					'name' => 'Pro',
					'key' => 'abcd-real-key',
				],
				[
					'name' => 'Team',
					'key' => 'old-team-key',
				],
			]
		);

		$this->assertSame( 'abcd-real-key', $clean[0]['key'] );
		$this->assertSame( 'fresh-key-typed', $clean[1]['key'] );
	}

	/**
	 * The status region is the repeater's own, and the empty message is not one.
	 */
	public function test_the_status_region_is_its_own_element(): void {
		foreach ( [ 'card', 'table' ] as $layout ) {
			$html = $this->render( $layout );

			$this->assertStringContainsString( 'field-kit__repeater-status', $html, $layout );
			$this->assertMatchesRegularExpression( '/class="field-kit__repeater-status[^"]*" aria-live="polite"/', $html, $layout );
			$this->assertDoesNotMatchRegularExpression( '/field-kit__repeater-empty[^>]*aria-live/', $html, $layout );
		}
	}

	/**
	 * A saved row says what it has behind it, for the question before it
	 * is removed; a new row, the template and a row with nothing say
	 * nothing. The question and the note are the list's, and `connect`
	 * names the list that trades rows.
	 */
	public function test_a_row_says_what_removing_it_affects(): void {
		$field = new Field(
			'fields',
			( new Registry() )->get( 'repeater' ),
			[
				'label'           => 'Fields',
				'input_name'      => 'fields',
				'collapsible'     => true,
				'row_title'       => 'country',
				'connect'         => 'spec_fields',
				'remove_question' => 'Delete the field?',
				'remove_note'     => 'Their values stay.',
				'remove_confirm'  => static fn( array $row ): string => 'GB' === ( $row['country'] ?? '' ) ? '27 products have a value for GB.' : '',
				'fields'          => self::SUB_FIELDS,
			],
			null
		);

		$html = ( new Renderer() )->render(
			$field->with_value(
				[
					[
						'country' => 'GB',
						'rate' => '20',
					],
					[
						'country' => 'FR',
						'rate' => '20',
					],
				]
			)
		);

		$this->assertSame( 1, substr_count( $html, 'data-remove-confirm="27 products have a value for GB."' ) );
		$this->assertStringContainsString( 'data-remove-question="Delete the field?"', $html );
		$this->assertStringContainsString( 'data-remove-note="Their values stay."', $html );
		$this->assertMatchesRegularExpression( '/<ol class="field-kit__repeater-rows" data-empty="false" data-connect="spec_fields">/', $html );
	}

	/**
	 * A repeater whose rows fold their optional fields away.
	 *
	 * @param array<int, array<string, mixed>> $value Stored rows.
	 * @param array<string, mixed>             $fold  The marker's own keys.
	 *
	 * @return string
	 */
	private function folded( array $value, array $fold = [] ): string {
		$field = new Field(
			'accounts',
			( new Registry() )->get( 'repeater' ),
			[
				'label'      => 'Accounts',
				'input_name' => 'accounts',
				'direction'  => 'column',
				'fields'     => [
					'name'  => [
						'type' => 'text',
						'label' => 'Holder',
					],
					'wires' => [
						'type' => 'accordion',
						'label' => 'International wires (optional)',
					] + $fold,
					'wire'  => [
						'type' => 'text',
						'label' => 'Wire routing number',
						'width' => 'half',
					],
					'place' => [
						'type' => 'textarea',
						'label' => 'Bank address',
					],
					'done'  => [
						'type' => 'accordion',
						'endpoint' => true,
					],
					'note'  => [
						'type' => 'text',
						'label' => 'Note',
					],
				],
			],
			null
		);

		return ( new Renderer() )->render( $field->with_value( $value ) );
	}

	/**
	 * An accordion marker among a row's fields folds what follows it, up
	 * to the endpoint, behind a heading the accordion script opens -- one
	 * marker is enough in a row -- and the rest are drawn after it.
	 *
	 * @return void
	 */
	public function test_a_row_folds_the_fields_after_an_accordion_marker(): void {
		$html = $this->folded( [ [ 'name' => 'Northwind' ] ] );

		// The saved row and the template.
		$this->assertSame( 2, substr_count( $html, 'field-kit__repeater-fold"' ) );
		$this->assertStringContainsString( '<span class="title">International wires (optional)</span>', $html );
		$this->assertMatchesRegularExpression( '/<button aria-expanded="false" class="privacy-settings-accordion-trigger" aria-controls="accounts_row0_wires" type="button">/', $html );
		$this->assertMatchesRegularExpression( '/<div id="accounts_row0_wires" class="field-kit__accordion-panel field-kit__repeater-fold-panel" hidden>.*name="accounts\[0\]\[wire\]".*name="accounts\[0\]\[place\]".*<\/div><\/div>/s', $html );

		// Before the fold, and after its endpoint, not inside it.
		$fold = (int) strpos( $html, 'accounts_row0_wires' );
		$this->assertLessThan( $fold, (int) strpos( $html, 'name="accounts[0][name]"' ) );
		$this->assertMatchesRegularExpression( '/<\/textarea>.*?<\/div><\/div>.*name="accounts\[0\]\[note\]"/s', $html );
	}

	/**
	 * A fold with something saved in it is drawn open: what was saved is
	 * never hidden. One marked `open` is too.
	 *
	 * @return void
	 */
	public function test_a_fold_holding_something_is_drawn_open(): void {
		$html = $this->folded( [
			[
				'name' => 'Northwind',
				'place' => "1 Churchill Place\nLondon",
			],
			[ 'name' => 'Other' ],
		] );

		$this->assertMatchesRegularExpression( '/aria-expanded="true" class="privacy-settings-accordion-trigger" aria-controls="accounts_row0_wires"/', $html );
		$this->assertMatchesRegularExpression( '/aria-expanded="false" class="privacy-settings-accordion-trigger" aria-controls="accounts_row1_wires"/', $html );
		$this->assertStringContainsString( '<div id="accounts_row0_wires" class="field-kit__accordion-panel field-kit__repeater-fold-panel">', $html );

		$open = $this->folded( [ [ 'name' => 'Northwind' ] ], [ 'open' => true ] );

		$this->assertStringContainsString( '<div id="accounts_row0_wires" class="field-kit__accordion-panel field-kit__repeater-fold-panel">', $open );
	}

	/**
	 * A switch that is off, a value at its default and a field its
	 * conditions hide are nothing to open a fold for; and the fold says its
	 * marker's key, as a field says its own.
	 *
	 * @return void
	 */
	public function test_a_fold_is_not_opened_by_what_nobody_filled_in(): void {
		$draw = static fn( array $row ): string => ( new Renderer() )->render(
			( new Field(
				'prices',
				( new Registry() )->get( 'repeater' ),
				[
					'label'      => 'Prices',
					'input_name' => 'prices',
					'direction'  => 'column',
					'fields'     => [
						'name'    => [
							'type' => 'text',
							'label' => 'Name',
						],
						'licence' => [
							'type' => 'accordion',
							'label' => 'Licence key',
						],
						'gives'   => [
							'type' => 'toggle',
							'label' => 'Give a key',
						],
						'every'   => [
							'type' => 'select',
							'label' => 'Counted in',
							'default' => 'year',
							'options' => [
								'day' => 'Days',
								'year' => 'Years',
							],
						],
						'sites'   => [
							'type' => 'number',
							'label' => 'Sites',
							'show_when' => [
								'field' => 'gives',
								'operator' => '=',
								'value' => '1',
							],
						],
					],
				],
				null
			) )->with_value( [ $row ] )
		);
		$open = 'aria-expanded="true" class="privacy-settings-accordion-trigger" aria-controls="prices_row0_licence"';
		$off  = [
			'name' => 'Standard',
			'gives' => 0,
			'every' => 'year',
			'sites' => '3',
		];

		$this->assertStringContainsString( 'field-kit__repeater-fold" data-field-key="licence"', $draw( $off ) );
		$this->assertStringNotContainsString( $open, $draw( $off ) );
		$this->assertStringContainsString( $open, $draw( [ 'gives' => 1 ] + $off ) );
		$this->assertStringContainsString( $open, $draw( [ 'every' => 'day' ] + $off ) );
	}

	/**
	 * A marker is no value: the row saves the fields in the fold, and
	 * nothing under the marker's key.
	 *
	 * @return void
	 */
	public function test_a_fold_saves_its_fields_and_no_marker(): void {
		$field = new Field(
			'accounts',
			( new Registry() )->get( 'repeater' ),
			[
				'label'      => 'Accounts',
				'input_name' => 'accounts',
				'fields'     => [
					'name'  => [
						'type' => 'text',
						'label' => 'Holder',
					],
					'wires' => [
						'type' => 'accordion',
						'label' => 'Wires',
					],
					'wire'  => [
						'type' => 'text',
						'label' => 'Wire routing number',
					],
				],
			],
			null
		);

		$saved = $field->type()->sanitize( [
			[
				'name' => 'Northwind',
				'wire' => '026009593',
				'wires' => 'x',
			],
		], $field );

		$this->assertSame( [
			[
				'name' => 'Northwind',
				'wire' => '026009593',
			],
		], $saved );
	}

	/**
	 * A hidden sub-field is no column: no header, no cell, and the empty
	 * row spans only the columns there are. Its input still posts, from
	 * the row's last cell, in the stored rows and the template alike.
	 */
	public function test_a_hidden_sub_field_is_not_a_column(): void {
		$field = new Field(
			'rates',
			( new Registry() )->get( 'repeater' ),
			[
				'label'      => 'Rates',
				'input_name' => 'rates',
				'layout'     => 'table',
				'fields'     => [
					'id' => [
						'type' => 'hidden',
						'label' => 'ID',
					],
				] + self::SUB_FIELDS,
			],
			null
		);

		$html = ( new Renderer() )->render( $field->with_value( [
			[
				'id' => '7',
				'country' => 'DE',
			],
		] ) );
		$rows = $this->rows( $html );

		$this->assertStringNotContainsString( '>ID</th>', $rows[0] );
		$this->assertStringNotContainsString( 'data-colname="ID"', $html );

		foreach ( [ $rows[0], $rows[1] ] as $row ) {
			$this->assertSame( count( self::SUB_FIELDS ) + 1, $this->cells( $row ) );
		}

		$this->assertMatchesRegularExpression( '#<td class="field-kit__repeater-actions">[^/]*<input[^>]*name="rates\[0\]\[id\]"[^>]*type="hidden" value="7"#', $rows[1] );
		$this->assertStringContainsString( 'colspan="' . ( count( self::SUB_FIELDS ) + 1 ) . '"', $html );
		$this->assertMatchesRegularExpression( '#<template[^>]*>.*name="rates\[[^\]]*\]\[id\]"[^>]*type="hidden".*</template>#s', $html );
	}
}
