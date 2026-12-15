/**
 * A select whose options are asked of the server: as the page loads for
 * the value the other field holds (keeping the saved choice), and again
 * each time it changes (taking the answer's default), row by row in a
 * repeater; an answer that is late for a value changed since is dropped,
 * and one with nothing in it leaves only the empty option.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

const asked = vi.fn();

vi.mock( '@wordpress/api-fetch', () => ( {
	default: ( options ) => asked( options ),
} ) );

let OptionsFrom;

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

	OptionsFrom =
		window.SugarCommerceFields[ 'sugarcommerce-fields' ].modules
			.OptionsFrom;
} );

afterEach( () => {
	asked.mockReset();
	OptionsFrom.forget();
} );

/**
 * The price options each product has, as an ability answers.
 */
const PRICES = {
	5: {
		variable: true,
		default: 2,
		options: [
			{ id: 1, label: 'Personal ($9.00)' },
			{ id: 2, label: 'Pro ($49.00)' },
		],
	},
	6: { variable: false, options: [] },
	7: { a: 'A', b: 'B' },
};

/**
 * Answer every request from PRICES, by the product asked about.
 */
function answering() {
	asked.mockImplementation( ( options ) => {
		const product = new URL( options.url ).searchParams.get(
			'input[product]'
		);

		return Promise.resolve( PRICES[ product ] || {} );
	} );
}

/**
 * Let every pending answer arrive.
 */
const settle = () => new Promise( ( done ) => setTimeout( done, 0 ) );

/**
 * A repeater of rows, each a product and its price option.
 *
 * @param {Array<Array<string>>} rows Each row's product and saved price.
 * @return {HTMLFormElement} The form.
 */
function form( rows ) {
	const from = JSON.stringify( {
		field: 'product',
		url: 'https://a.test/wp-json/wp-abilities/v1/abilities/x/list-prices/run',
		key: 'input[product]',
		waiting: 'Choose a product first',
	} );

	document.body.innerHTML =
		'<form><ol>' +
		rows
			.map(
				( [ , price ], index ) =>
					`<li class="field-kit__repeater-row">` +
					`<select name="items[${ index }][product]"><option value="">-</option><option value="5">Five</option><option value="6">Six</option><option value="7">Seven</option></select>` +
					`<select name="items[${ index }][price_id]" data-options-from='${ from }'><option value="">Single price</option>` +
					( price
						? `<option value="${ price }" selected>${ price }</option>`
						: '' ) +
					'</select></li>'
			)
			.join( '' ) +
		'</ol></form>';

	document
		.querySelectorAll( 'select[name$="[product]"]' )
		.forEach( ( select, index ) => {
			select.value = rows[ index ][ 0 ];
		} );

	return document.querySelector( 'form' );
}

/**
 * A row's controls.
 *
 * @param {number} index The row.
 * @return {{product: HTMLSelectElement, price: HTMLSelectElement}} Them.
 */
const row = ( index ) => ( {
	product: document.querySelector( `[name="items[${ index }][product]"]` ),
	price: document.querySelector( `[name="items[${ index }][price_id]"]` ),
} );

/**
 * The options of a select, as value and text.
 *
 * @param {HTMLSelectElement} select The select.
 * @return {string[]} `value:text` each.
 */
const listed = ( select ) =>
	Array.from( select.options ).map(
		( option ) => option.value + ':' + option.textContent
	);

describe( 'OptionsFrom', () => {
	test( 'each row is filled for its own product, keeping its saved choice', async () => {
		answering();
		form( [
			[ '5', '1' ],
			[ '6', '' ],
			[ '', '' ],
		] );

		OptionsFrom.init( document );
		await settle();

		expect( listed( row( 0 ).price ) ).toEqual( [
			':Single price',
			'1:Personal ($9.00)',
			'2:Pro ($49.00)',
		] );
		expect( row( 0 ).price.value ).toBe( '1' );
		expect( listed( row( 1 ).price ) ).toEqual( [ ':Single price' ] );
		expect( listed( row( 2 ).price ) ).toEqual( [
			':Choose a product first',
		] );
		expect( asked ).toHaveBeenCalledTimes( 2 );
	} );

	test( 'a product picked asks again and takes its default', async () => {
		answering();
		form( [ [ '', '' ] ] );
		OptionsFrom.init( document );

		const { product, price } = row( 0 );
		let changed = 0;

		price.addEventListener( 'change', () => changed++ );
		product.value = '5';
		product.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		await settle();

		expect( price.value ).toBe( '2' );
		expect( changed ).toBe( 1 );

		// A plain map of value to label is a list too.
		product.value = '7';
		product.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		await settle();

		expect( listed( price ) ).toEqual( [ ':Single price', 'a:A', 'b:B' ] );
		expect( price.value ).toBe( '' );

		// Back to nothing: no request, the waiting words.
		product.value = '';
		product.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		await settle();

		expect( listed( price ) ).toEqual( [ ':Choose a product first' ] );
		expect( asked ).toHaveBeenCalledTimes( 2 );
	} );

	test( 'an answer for a product changed since is dropped, and one product is asked once', async () => {
		const pending = {};

		asked.mockImplementation( ( options ) => {
			const product = new URL( options.url ).searchParams.get(
				'input[product]'
			);

			return new Promise( ( done ) => {
				pending[ product ] = () => done( PRICES[ product ] );
			} );
		} );

		form( [ [ '', '' ] ] );
		OptionsFrom.init( document );

		const { product, price } = row( 0 );

		product.value = '5';
		product.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		product.value = '7';
		product.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		pending[ 7 ]();
		await settle();
		pending[ 5 ]();
		await settle();

		expect( listed( price ) ).toEqual( [ ':Single price', 'a:A', 'b:B' ] );

		product.value = '5';
		product.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		await settle();

		expect( price.value ).toBe( '2' );
		expect( asked ).toHaveBeenCalledTimes( 2 );
	} );

	test( 'a failed request leaves the saved choice', async () => {
		asked.mockImplementation( () =>
			Promise.reject( { code: 'rest_forbidden', data: { status: 403 } } )
		);
		form( [ [ '5', '1' ] ] );

		OptionsFrom.init( document );
		await settle();

		expect( row( 0 ).price.value ).toBe( '1' );
	} );
} );
