<?php
/**
 * A sortable of rows as the field kit draws it, for the browser test:
 * three gateways, one off, with a handle, a switch and a button each.
 * Printed as JSON: `{ "html": "..." }`.
 *
 * Run by sortable-rows.spec.mjs with `php tests/browser/sortable-rows.php`.
 *
 * @package SugarCommerce\Fields
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/bootstrap.php';

use SugarCommerce\Fields\Field;
use SugarCommerce\Fields\Registry;
use SugarCommerce\Fields\Renderer;

$sortable_type = ( new Registry() )->get( 'sortable' );
$sortable      = new Field(
	'gateways',
	$sortable_type,
	array_merge(
		$sortable_type->defaults(),
		[
			'label'      => 'Gateways',
			'input_name' => 'shop[gateways]',
			'options'    => [
				'stripe' => 'Stripe',
				'paypal' => 'PayPal',
				'bank'   => 'Bank transfer',
			],
			'selectable' => true,
			'appearance' => 'switch',
			'keep_order' => true,
			'min'        => 1,
			'lead'       => true,
			'row'        => static fn( string $key, string $label ): array => [
				'body'   => '<strong>' . $label . '</strong> <span data-sortable-lead hidden>Default</span><p>A line about ' . $label . ', long enough to wrap on a phone.</p>',
				'after'  => '<a class="button" href="#' . $key . '">Manage</a>',
				'prefer' => true,
			],
		]
	),
	[
		'order' => [ 'stripe', 'paypal', 'bank' ],
		'off'   => [ 'bank' ],
	]
);

echo json_encode( [ 'html' => ( new Renderer() )->render( $sortable ) ] );
