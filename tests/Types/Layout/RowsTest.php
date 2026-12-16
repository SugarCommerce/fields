<?php
/**
 * The rows type.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

namespace SugarCommerce\Fields\Tests\Types\Layout;

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;
use SugarCommerce\Fields\Types\Layout\RowsType;
use PHPUnit\Framework\TestCase;

/**
 * A short framed list: a title and a quiet line a row, the heading over
 * it, markup only where the caller says it escaped it, and nothing at all
 * for no rows.
 */
final class RowsTest extends TestCase {

	public function test_a_row_is_its_title_and_its_line(): void {
		$this->assertSame(
			'<p class="field-kit__rows-heading">Recently triggered</p><ul class="field-kit__rows" role="list">'
			. '<li><span class="field-kit__rows-title">Email &lt;b&gt;x&lt;/b&gt;</span><span class="field-kit__rows-meta">3 stopped &amp; more</span></li>'
			. '<li><span class="field-kit__rows-title">IP 10.0.0.1</span><span class="field-kit__rows-meta"><time title="1 Dec">a week ago</time></span></li>'
			. '</ul>',
			RowsType::list(
				[
					[
						'title' => 'Email <b>x</b>',
						'meta' => '3 stopped & more',
					],
					[
						'title' => 'IP 10.0.0.1',
						'meta_html' => '<time title="1 Dec">a week ago</time>',
					],
					[ 'meta' => 'No title: left out' ],
					'not a row',
				],
				'Recently triggered'
			)
		);
	}

	public function test_no_rows_draws_nothing(): void {
		$this->assertSame( '', RowsType::list( [] ) );
		$this->assertSame( '', RowsType::list( [ [ 'title' => '' ] ], 'Heading' ) );
	}

	public function test_as_a_field_the_rows_may_be_asked_for(): void {
		$type  = ( new Registry() )->get( 'rows' );
		$field = new Field(
			'devices',
			$type,
			array_merge(
				$type->defaults(),
				[
					'type' => 'rows',
					'rows' => static fn(): array => [
						[
							'title' => 'iPhone',
							'meta' => 'Last used today',
						],
					],
				]
			),
			null
		);

		$html = ( new Renderer() )->render( $field );

		$this->assertStringContainsString( '<span class="field-kit__rows-title">iPhone</span><span class="field-kit__rows-meta">Last used today</span>', $html );
		$this->assertStringNotContainsString( 'field-kit__rows-heading', $html );
	}
}
