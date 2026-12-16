<?php
/**
 * Chips, drawn on their own.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Layout;

use SugarCommerce\Fields\Support\Chips;
use PHPUnit\Framework\TestCase;

/**
 * A word is a plain chip; a label with a state is two parts, in a tone,
 * with words on hover; an unknown tone is none; nothing to say is left
 * out; a fold puts them behind a disclosure; every word is text.
 */
final class ChipsTest extends TestCase {

	public function test_words_and_labelled_states(): void {
		$html = Chips::html(
			[
				'Card',
				[
					'label' => 'VPN',
					'state' => 'Paid plans',
					'tone'  => 'warning',
					'title' => 'On the Pro plan',
				],
				[
					'label' => 'Country',
					'state' => 'Yes',
					'tone'  => 'nonsense',
				],
				[ 'label' => '' ],
				[ 'nothing' ],
			],
			[ 'class' => 'myshop-says' ]
		);

		$this->assertSame(
			'<ul class="field-kit__chips myshop-says" role="list">'
			. '<li class="field-kit__chip">Card</li>'
			. '<li class="field-kit__chip field-kit__chip--warning" title="On the Pro plan"><span class="field-kit__chip-label">VPN</span><span class="field-kit__chip-state">Paid plans</span></li>'
			. '<li class="field-kit__chip"><span class="field-kit__chip-label">Country</span><span class="field-kit__chip-state">Yes</span></li>'
			. '</ul>',
			$html
		);
	}

	public function test_none_folded_and_escaped(): void {
		$this->assertSame( '', Chips::html( [] ) );
		$this->assertSame( '', Chips::html( 'Card' ) );
		$this->assertStringStartsWith( '<details class="field-kit__facts-fold"><summary>All 9</summary><ul', Chips::html( [ 'EUR' ], [ 'fold' => 'All 9' ] ) );
		$this->assertStringContainsString( '&lt;b&gt;', Chips::html( [
			[
				'label' => '<b>',
				'state' => 'x',
				'title' => '"',
			],
		] ) );
		$this->assertStringContainsString( 'title="&quot;"', Chips::html( [
			[
				'label' => '<b>',
				'state' => 'x',
				'title' => '"',
			],
		] ) );
	}
}
