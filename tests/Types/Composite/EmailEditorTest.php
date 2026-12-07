<?php
/**
 * Email panel tests.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Composite;

use SugarCommerce\Fields\Context\OptionContext;
use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\FieldSet;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * An email is four controls, a tag reference and two actions. A settings-table
 * row is built for one control beside one label, so the panel has to say it
 * wants the whole row — and its parts have to be the same set at render time
 * and at save time, or a part is drawn and never stored.
 */
final class EmailEditorTest extends TestCase {

	/**
	 * Reset the stubbed option store.
	 */
	protected function setUp(): void {
		$GLOBALS['fk_options'] = [];
	}

	/**
	 * Build an email field.
	 *
	 * @param array<string, mixed> $config Field configuration.
	 * @param mixed                $value  Stored value.
	 *
	 * @return Field
	 */
	private function field( array $config = [], mixed $value = null ): Field {
		$registry = new Registry();
		$type     = $registry->get( 'email_editor' );

		return new Field(
			'receipt',
			$type,
			array_merge( $type->defaults(), [ 'label' => 'Purchase receipt' ], $config ),
			$value
		);
	}

	/**
	 * It renders core's panel, not a bare stack of inputs.
	 */
	public function test_it_renders_cores_accordion(): void {
		$html = ( new Renderer() )->render( $this->field() );

		$this->assertStringContainsString( 'class="privacy-settings-accordion field-kit__accordion field-kit__email"', $html );
		$this->assertStringContainsString( 'privacy-settings-accordion-trigger', $html );
		$this->assertStringContainsString( 'class="field-kit__accordion-panel"', $html );
		$this->assertStringNotContainsString( 'postbox', $html );
	}

	/**
	 * The panel is a named region, and the name is its own heading.
	 *
	 * There is no single control here to point a `<label for>` at, and a
	 * label naming the whole panel would be read before every control in it.
	 */
	public function test_the_panel_is_a_named_region(): void {
		$html = ( new Renderer() )->render( $this->field() );

		$this->assertStringContainsString( 'role="region"', $html );
		$this->assertStringContainsString( 'aria-labelledby="receipt__title"', $html );
		$this->assertStringContainsString( 'id="receipt__title"', $html );
		$this->assertStringContainsString( '<span class="title">Purchase receipt</span>', $html );
		$this->assertStringNotContainsString( '<label for="receipt"', $html );
	}

	/**
	 * A description is referenced by the region.
	 *
	 * The renderer builds the association for a control this field does not
	 * have, so without the region taking it the description sits below the
	 * panel referenced by nothing.
	 */
	public function test_the_region_references_its_description(): void {
		$html = ( new Renderer() )->render( $this->field( [ 'description' => 'Sent after a purchase.' ] ) );

		$this->assertStringContainsString( 'aria-describedby="receipt__description"', $html );
		$this->assertStringContainsString( 'id="receipt__description"', $html );
	}

	/**
	 * It wants the whole row.
	 */
	public function test_it_spans_the_row(): void {
		$this->assertTrue( $this->field()->type()->spans_row() );
		$this->assertTrue( $this->field()->type()->is_self_labelling() );
		$this->assertFalse( $this->field()->type()->is_grouped() );
	}

	/**
	 * A subject and a body always; a recipient and a heading only when asked.
	 *
	 * An admin notice has a fixed recipient and a plain-text email has no
	 * heading. An input for something the sender ignores is worse than none.
	 */
	public function test_optional_parts_are_opt_in(): void {
		$plain = ( new Renderer() )->render( $this->field() );

		$this->assertStringContainsString( 'name="receipt[subject]"', $plain );
		$this->assertStringContainsString( 'receipt[body]', $plain );
		$this->assertStringNotContainsString( 'name="receipt[recipient]"', $plain );
		$this->assertStringNotContainsString( 'name="receipt[heading]"', $plain );

		$full = ( new Renderer() )->render(
			$this->field(
				[
					'recipient' => true,
					'heading'   => true,
				]
			)
		);

		$this->assertStringContainsString( 'name="receipt[recipient]"', $full );
		$this->assertStringContainsString( 'name="receipt[heading]"', $full );
	}

	/**
	 * The collapse control is core's accordion chevron.
	 *
	 * The same trigger the collapsible sections draw, so the two fold the
	 * same way and edit.css styles the chevron; nothing here has to restate
	 * a glyph core scopes to some other screen.
	 */
	public function test_the_collapse_control_is_cores_chevron(): void {
		$html = ( new Renderer() )->render( $this->field() );

		$this->assertStringContainsString( '<span class="icon"></span>', $html );
		$this->assertStringContainsString( 'aria-expanded="true"', $html );
		$this->assertMatchesRegularExpression( '/aria-controls="([^"]+)".*<div id="\\1" class="field-kit__accordion-panel">/s', $html );
	}

	/**
	 * The header keeps the chevron's room at its end.
	 *
	 * Core places the chevron absolutely, 1.5em from the end, and pads the
	 * header 3.5em there to keep the words clear of it. The modern card's
	 * padding of 20px all round took that away, and on a phone an email's
	 * summary ran under the chevron.
	 */
	public function test_the_header_keeps_room_for_the_chevron(): void {
		$css = (string) file_get_contents( dirname( __DIR__, 3 ) . '/assets/css/field-kit.css' );

		preg_match( '/\.field-kit__settings--modern \.field-kit__email \.privacy-settings-accordion-trigger \{([^}]*)\}/', $css, $rule );

		$this->assertNotEmpty( $rule, 'The header has no rule.' );
		$this->assertMatchesRegularExpression( '/padding-inline-end:\s*(\d+)px/', $rule[1] );

		preg_match( '/padding-inline-end:\s*(\d+)px/', $rule[1], $end );

		// 1.5em to the chevron plus the chevron itself, at 14px.
		$this->assertGreaterThanOrEqual( 44, (int) $end[1] );
	}

	/**
	 * The panel has room at the top.
	 *
	 * The first control used to sit against the header's border; the
	 * accordion panel the sections share pads on every side.
	 */
	public function test_the_panel_has_padding_at_the_top(): void {
		$css = (string) file_get_contents( dirname( __DIR__, 3 ) . '/assets/css/field-kit.css' );

		preg_match( '/\.field-kit__accordion-panel \{([^}]*)\}/', $css, $rule );

		$this->assertNotEmpty( $rule, 'The panel body has no rule.' );
		$this->assertDoesNotMatchRegularExpression( '/padding:\s*0\s/', $rule[1] );
	}

	/**
	 * Every part says what it is for.
	 *
	 * A stack of four unlabelled boxes in a panel is worse than the same four
	 * in a table, because the table at least puts the name beside each one.
	 */
	public function test_every_part_has_a_description(): void {
		$field = $this->field(
			[
				'recipient' => true,
				'heading'   => true,
			]
		);

		$parts = ( new \ReflectionObject( $field->type() ) )->getMethod( 'parts' );

		foreach ( $parts->invoke( $field->type(), $field ) as $key => $config ) {
			$this->assertNotSame(
				'',
				(string) ( $config['description'] ?? '' ),
				sprintf( 'The %s part has no description.', $key )
			);
		}
	}

	/**
	 * The parts drawn are the parts saved.
	 *
	 * Rendering and sanitizing resolve them separately, and a set that
	 * disagreed would draw a control whose value is silently dropped.
	 */
	public function test_every_rendered_part_is_saved(): void {
		$context = new OptionContext( 'fk_test' );

		$set = new FieldSet(
			[
				'receipt' => [
					'type'      => 'email_editor',
					'label'     => 'Purchase receipt',
					'recipient' => true,
					'heading'   => true,
				],
			],
			$context,
			'fk_test'
		);

		$set->save(
			[
				'receipt' => [
					'recipient' => 'billing@example.test',
					'subject'   => 'Your receipt',
					'heading'   => 'Thanks!',
					'body'      => '<p>Here it is.</p>',
				],
			]
		);

		$stored = $GLOBALS['fk_options']['fk_test']['receipt'];

		$this->assertSame( 'billing@example.test', $stored['recipient'] );
		$this->assertSame( 'Your receipt', $stored['subject'] );
		$this->assertSame( 'Thanks!', $stored['heading'] );
		$this->assertStringContainsString( 'Here it is.', $stored['body'] );
	}

	/**
	 * A part that was not offered is not stored either.
	 */
	public function test_a_part_that_was_not_offered_is_not_stored(): void {
		$context = new OptionContext( 'fk_test' );

		$set = new FieldSet(
			[ 'receipt' => [ 'type' => 'email_editor' ] ],
			$context,
			'fk_test'
		);

		$set->save(
			[
				'receipt' => [
					'subject'   => 'Your receipt',
					'recipient' => 'sneaked@example.test',
				],
			]
		);

		$this->assertArrayNotHasKey( 'recipient', $GLOBALS['fk_options']['fk_test']['receipt'] );
	}

	/**
	 * Stored values come back into their parts.
	 */
	public function test_stored_values_round_trip(): void {
		$html = ( new Renderer() )->render(
			$this->field(
				[ 'recipient' => true ],
				[
					'recipient' => 'billing@example.test',
					'subject'   => 'Your receipt',
				]
			)
		);

		$this->assertStringContainsString( 'value="billing@example.test"', $html );
		$this->assertStringContainsString( 'value="Your receipt"', $html );
	}

	/**
	 * Merge tags reach the body editor rather than a list of their own.
	 *
	 * They used to be a permanent block of codes under the editor, which is
	 * a lot of panel for a reference nobody reads twice. They belong beside
	 * Add Media, where someone writing the body already is.
	 */
	public function test_merge_tags_are_handed_to_the_body(): void {
		$field = $this->field(
			[
				'tags' => [
					[
						'name' => 'Customer name',
						'tag'  => '{customer_name}',
					],
				],
			]
		);

		$parts = ( new \ReflectionObject( $field->type() ) )->getMethod( 'parts' );

		$resolved = $parts->invoke( $field->type(), $field );

		$this->assertArrayHasKey( 'tags', $resolved['body'] );
		$this->assertSame( $field->get( 'tags' ), $resolved['body']['tags'] );
	}

	/**
	 * The panel no longer carries a tag list of its own.
	 */
	public function test_the_panel_has_no_inline_tag_list(): void {
		$html = ( new Renderer() )->render( $this->field( [ 'tags' => [ '{site_name}' ] ] ) );

		$this->assertStringNotContainsString( 'field-kit__email-tags', $html );
	}

	/**
	 * A button is only drawn for a handler that was registered.
	 *
	 * One for a handler nobody registered posts to a 404, which looks exactly
	 * like a button that does nothing.
	 */
	public function test_actions_are_only_drawn_for_registered_handlers(): void {
		$this->assertStringNotContainsString(
			'field-kit__email-action"',
			( new Renderer() )->render( $this->field() )
		);

		$html = ( new Renderer() )->render(
			$this->field( [ 'action_names' => [ 'preview' => 'receipt_preview' ] ] )
		);

		$this->assertSame( 1, substr_count( $html, 'field-kit__email-action"' ) );
		$this->assertStringContainsString( 'data-action="receipt_preview"', $html );
	}

	/**
	 * A panel can start closed.
	 */
	public function test_a_panel_can_start_closed(): void {
		$html = ( new Renderer() )->render( $this->field( [ 'collapsed' => true ] ) );

		$this->assertStringContainsString( 'class="field-kit__accordion-panel" hidden>', $html );
		$this->assertStringContainsString( 'aria-expanded="false"', $html );
	}

	/**
	 * The parts can be replaced wholesale.
	 */
	public function test_the_parts_can_be_replaced(): void {
		$html = ( new Renderer() )->render(
			$this->field(
				[
					'fields' => [
						'sms' => [
							'type'  => 'text',
							'label' => 'SMS text',
						],
					],
				]
			)
		);

		$this->assertStringContainsString( 'name="receipt[sms]"', $html );
		$this->assertStringNotContainsString( 'name="receipt[subject]"', $html );
	}

	/**
	 * A handler's preview has somewhere to land.
	 *
	 * The script fills `.field-kit__action-preview` with whatever a handler
	 * returns as data.html. The stylesheet styled that region and nothing
	 * rendered it, so a Preview button reported success with nothing to see.
	 */
	public function test_the_preview_region_is_rendered(): void {
		$registry = new Registry();

		foreach ( [ 'email_editor', 'action_button' ] as $type ) {
			$config = [
				'label'        => 'Demo',
				'input_name'   => 'demo',
				'action_names' => [
					'preview' => 'demo_preview',
					'run' => 'demo_run',
				],
			];

			$html = ( new Renderer() )->render( new Field( 'demo', $registry->get( $type ), $config, null ) );

			$this->assertStringContainsString( '<div class="field-kit__action-preview" hidden></div>', $html, $type );
		}
	}

	/**
	 * With nothing more to say, the header is the name, as it always was.
	 */
	public function test_the_header_is_the_name_alone_by_default(): void {
		$html = ( new Renderer() )->render( $this->field() );

		$this->assertStringContainsString( '<span class="title">Purchase receipt</span>', $html );
		$this->assertStringNotContainsString( 'field-kit__email-summary', $html );
		$this->assertStringNotContainsString( 'field-kit__settings-card-status', $html );
	}

	/**
	 * A summary, a status and who it is for are in the header -- inside the
	 * button, so they are there while the panel is folded.
	 */
	public function test_the_header_says_when_it_is_sent_and_how_it_stands(): void {
		$html = ( new Renderer() )->render(
			$this->field(
				[
					'collapsed' => true,
					'summary'   => 'Sent when a payment <goes> through.',
					'meta'      => 'To the customer',
					'status'    => [
						'label' => 'Paused',
						'tone'  => 'warning',
					],
				]
			)
		);

		preg_match( '#<button[^>]*privacy-settings-accordion-trigger[^>]*>(.*?)</button>#s', $html, $button );

		$this->assertStringContainsString( '<span class="field-kit__email-name">Purchase receipt</span>', $button[1] );
		$this->assertStringContainsString( '<span class="field-kit__email-summary">Sent when a payment &lt;goes&gt; through.</span>', $button[1] );
		$this->assertStringContainsString( '<span class="field-kit__email-meta">To the customer</span>', $button[1] );
		$this->assertStringContainsString( 'field-kit__settings-card-status--warning">Paused</span>', $button[1] );

		// Phrasing only: a button may hold nothing else.
		$this->assertStringNotContainsString( '<div', $button[1] );
		$this->assertStringNotContainsString( '<p', $button[1] );
	}

	/**
	 * A status that follows a switch says what the switch holds: its
	 * default until it is saved, then what was saved.
	 */
	public function test_a_status_follows_one_of_the_panels_switches(): void {
		$config = [
			'status' => [
				'field' => 'enabled',
				'on'    => 'On',
				'off'   => 'Off',
			],
			'fields' => [
				'enabled' => [
					'type'    => 'toggle',
					'default' => 1,
				],
				'subject' => [ 'type' => 'text' ],
			],
		];

		$unsaved = ( new Renderer() )->render( $this->field( $config ) );

		$this->assertStringContainsString( 'field-kit__settings-card-status--success" data-follows="enabled" data-on="On" data-off="Off">On</span>', $unsaved );

		$off = ( new Renderer() )->render( $this->field( $config, [ 'enabled' => 0 ] ) );

		$this->assertStringContainsString( 'field-kit__settings-card-status--neutral" data-follows="enabled" data-on="On" data-off="Off">Off</span>', $off );

		$on = ( new Renderer() )->render( $this->field( $config, [ 'enabled' => '1' ] ) );

		$this->assertStringContainsString( '>On</span>', $on );

		// Read as Value::is_on() reads a switch, so the status and the
		// setting cannot disagree: "true" from a filter is on.
		$filtered = ( new Renderer() )->render( $this->field( $config, [ 'enabled' => 'true' ] ) );

		$this->assertStringContainsString( '>On</span>', $filtered );
	}

	/**
	 * The header button's markup.
	 *
	 * @param Field $field The field.
	 *
	 * @return string
	 */
	private function header_of( Field $field ): string {
		preg_match( '#<button[^>]*privacy-settings-accordion-trigger[^>]*>(.*?)</button>#s', ( new Renderer() )->render( $field ), $button );

		return $button[1] ?? '';
	}

	/**
	 * Who it goes to is an outline pill with a mark chosen by the kind of
	 * recipient -- not by its words, which are the plugin's -- read out as
	 * its words, and apart from the status pill.
	 */
	public function test_who_it_goes_to_is_a_pill_marked_by_its_kind(): void {
		$icons = [
			'site'     => 'user',
			'customer' => 'envelope',
		];

		foreach ( $icons as $kind => $icon ) {
			$header = $this->header_of(
				$this->field(
					[
						'status' => [ 'label' => 'On' ],
						'to'     => [
							'kind'  => $kind,
							'label' => 'Für dich',
						],
					]
				)
			);

			$this->assertStringContainsString( 'class="field-kit__email-to field-kit__email-to--' . $kind . '"', $header );
			$this->assertStringContainsString( '<span class="field-kit__email-to-text">Für dich</span>', $header, 'The words are read out.' );
			$this->assertSame( 1, substr_count( $header, '<svg' ), $kind . ': one mark' );
			$this->assertSame( $this->icon( $icon ), $this->icon_in( $header ), $kind . ' is marked with ' . $icon );
			$this->assertMatchesRegularExpression( '#<svg[^>]*aria-hidden="true"#', $header, 'The mark is not read out.' );
			$this->assertLessThan( strpos( $header, 'field-kit__email-to ' ), strpos( $header, 'field-kit__settings-card-status' ), 'After the status.' );
			$this->assertStringNotContainsString( 'field-kit__email-to field-kit__settings-card-status', $header );
		}

		// An address is the address, whole in its title, with an at sign,
		// and read out as who it goes to.
		$header = $this->header_of(
			$this->field(
				[
					'to' => [
						'kind'    => 'address',
						'label'   => 'accounts-and-billing@example.test',
						'address' => 'An %s',
					],
				]
			)
		);

		$this->assertStringContainsString( 'field-kit__email-to--address" title="accounts-and-billing@example.test"', $header );
		$this->assertStringContainsString( '<span class="screen-reader-text">An accounts-and-billing@example.test</span>', $header );
		$this->assertStringContainsString( '<span class="field-kit__email-to-text" aria-hidden="true">accounts-and-billing@example.test</span>', $header );
		$this->assertSame( $this->icon( 'at-symbol' ), $this->icon_in( $header ) );

		// A kind it does not know has its words and no mark.
		$header = $this->header_of( $this->field( [ 'to' => [ 'label' => 'To the team' ] ] ) );

		$this->assertStringContainsString( 'field-kit__email-to--other', $header );
		$this->assertStringNotContainsString( '<svg', $header );

		$this->assertStringNotContainsString( 'field-kit__email-to', $this->header_of( $this->field() ) );
	}

	/**
	 * To the site, until an address is typed in its Send to box: then that
	 * address. Both marks are there for the script to swap as it is typed.
	 */
	public function test_who_it_goes_to_follows_its_send_to_box(): void {
		$config = [
			'recipient' => true,
			'to'        => [
				'kind'    => 'site',
				'label'   => 'To you',
				'field'   => 'recipient',
				'address' => 'To %s',
			],
		];

		$empty = $this->header_of( $this->field( $config, [ 'recipient' => '' ] ) );

		$this->assertStringContainsString( 'class="field-kit__email-to field-kit__email-to--site" data-to-field="recipient" data-label="To you" data-kind="site" data-spoken="To %s"', $empty );
		$this->assertStringContainsString( '<span class="field-kit__email-to-text">To you</span>', $empty );
		$this->assertStringContainsString( 'field-kit__email-to-icon field-kit__email-to-icon--kind', $empty );
		$this->assertStringContainsString( 'field-kit__email-to-icon field-kit__email-to-icon--address', $empty );

		$typed = $this->header_of( $this->field( $config, [ 'recipient' => ' ops@example.test, me@example.test ' ] ) );

		$this->assertStringContainsString( 'field-kit__email-to--address" data-to-field="recipient"', $typed );
		$this->assertStringContainsString( 'title="ops@example.test, me@example.test"', $typed );
		$this->assertStringContainsString( '<span class="screen-reader-text">To ops@example.test, me@example.test</span>', $typed );
	}

	/**
	 * A part hidden by its show_when sends nothing, and one asked to keep
	 * what it holds does; one not asked is saved as what was sent.
	 */
	public function test_a_hidden_part_asked_to_keep_its_value_keeps_it(): void {
		$field = $this->field(
			[
				'fields' => [
					'frequency' => [
						'type'    => 'select',
						'options' => [
							'weekly'  => 'Weekly',
							'monthly' => 'Monthly',
						],
					],
					'day'       => [
						'type'             => 'select',
						'options'          => [
							'1' => 'Monday',
							'3' => 'Wednesday',
						],
						'show_when'        => [ 'frequency' => 'weekly' ],
						'keep_when_hidden' => true,
					],
					'hour'      => [
						'type'      => 'text',
						'show_when' => [ 'frequency' => 'weekly' ],
					],
				],
			],
			[
				'frequency' => 'weekly',
				'day'       => '3',
				'hour'      => '9',
			]
		);
		$type  = $field->type();

		$this->assertSame(
			[
				'frequency' => 'monthly',
				'day'       => '3',
				'hour'      => '',
			],
			$type->sanitize( [ 'frequency' => 'monthly' ], $field )
		);

		// Shown, what was sent.
		$this->assertSame( '1', $type->sanitize( [
			'frequency' => 'weekly',
			'day' => '1',
		], $field )['day'] );
	}

	/**
	 * One icon's drawing, without its attributes.
	 *
	 * @param string $name A Heroicons outline name.
	 *
	 * @return string
	 */
	private function icon( string $name ): string {
		return $this->icon_in( \SugarCommerce\Fields\Icons\Icons::render( 'heroicons-outline:' . $name ) );
	}

	/**
	 * The drawing inside the first icon in some markup.
	 *
	 * @param string $html The markup.
	 *
	 * @return string
	 */
	private function icon_in( string $html ): string {
		preg_match( '#<svg[^>]*>(.*?)</svg>#s', $html, $svg );

		return $svg[1] ?? '';
	}
}
