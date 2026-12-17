/**
 * A price box shows what it will save: letters and signs go as the box is
 * left, the way PHP takes them out, and the amount stays as it was typed.
 */

import { beforeAll, expect, test, vi } from 'vitest';

vi.mock( '@wordpress/api-fetch', () => ( {
	default: () => Promise.resolve( {} ),
} ) );

let modules;

beforeAll( async () => {
	Object.defineProperty( document, 'currentScript', {
		value: { id: 'sugarcommerce-fields-js' },
		configurable: true,
	} );
	window.SugarCommerceFields = {
		'sugarcommerce-fields': {
			restUrl: 'https://a.test/wp-json/sugarcommerce-fields/v1/',
			restNonce: 'n',
			i18n: {},
			icons: {},
		},
	};

	document.body.setAttribute(
		'data-field-kit-build',
		'sugarcommerce-fields'
	);

	await import( '../../assets/js/field-kit.js' );

	modules = window.SugarCommerceFields[ 'sugarcommerce-fields' ].modules;
} );

test.each( [
	[ 'twenty', '' ],
	[ '20 pounds', '20' ],
	[ '£1,234.50', '1,234.50' ],
	[ '1 234,50 €', '1234,50' ],
	[ '-5.00', '-5.00' ],
	[ '49.999', '49.999' ],
] )( '%s is left as %s', ( typed, kept ) => {
	document.body.innerHTML =
		'<div class="field-kit__money"><span class="field-kit__money-symbol">£</span><input type="text"></div>';

	modules.Money.init( document.body );

	const input = document.querySelector( 'input' );

	input.value = typed;
	input.dispatchEvent( new Event( 'change', { bubbles: true } ) );

	expect( input.value ).toBe( kept );
} );
