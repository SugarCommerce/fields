/**
 * A remote picker with an initial list (`data-initial`) shows it on opening,
 * before anything is typed, asks again when what was typed is cleared, and
 * searches as before once something is; one without waits for a term.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

const asked = [];

vi.mock( '@wordpress/api-fetch', () => ( {
	default: ( options ) => {
		const term = new URL( options.url ).searchParams.get( 'q' ) || '';

		asked.push( term );

		const results =
			'' === term
				? Array.from( { length: 12 }, ( unused, at ) => ( {
						id: String( at + 1 ),
						text: 'Best ' + ( at + 1 ),
					} ) )
				: [ { id: '99', text: 'Found ' + term } ];

		return Promise.resolve( { results, more: false } );
	},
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

afterEach( () => {
	document.body.innerHTML = '';
	asked.length = 0;
} );

/**
 * A remote picker, built into its combobox.
 *
 * @param {boolean} initial Whether it has an initial list.
 * @return {Object} The input and the list.
 */
function picker( initial ) {
	document.body.innerHTML =
		'<label for="pick">Product</label>' +
		'<select id="pick" name="pick" class="field-kit__relational"' +
		' data-search-endpoint="https://a.test/wp-json/sugarcommerce-fields/v1/search"' +
		' data-search-source="products" data-min-chars="1"' +
		( initial ? ' data-initial="true"' : '' ) +
		'><option value="">All products</option></select>';

	modules.Combobox.init( document );

	return {
		input: document.querySelector( '.field-kit__combobox-input' ),
		list: document.querySelector( '.field-kit__combobox-list' ),
	};
}

/**
 * Let the timers and the answers run.
 *
 * @param {number} ms How long.
 */
const wait = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

/**
 * The options the list shows.
 *
 * @param {Element} list The list.
 * @return {string[]} Their words.
 */
const shown = ( list ) =>
	Array.from( list.querySelectorAll( '[role="option"]' ) ).map(
		( option ) => option.textContent
	);

describe( 'a picker with an initial list', () => {
	test( 'shows it on opening, before anything is typed', async () => {
		const { input, list } = picker( true );

		input.focus();
		input.dispatchEvent( new MouseEvent( 'mousedown', { bubbles: true } ) );
		await wait( 20 );

		expect( asked ).toEqual( [ '' ] );
		expect( list.hidden ).toBe( false );
		expect( shown( list ) ).toHaveLength( 12 );
		expect( shown( list )[ 0 ] ).toBe( 'Best 1' );
	} );

	test( 'searches once something is typed, and offers the list again when it is cleared', async () => {
		const { input, list } = picker( true );

		input.focus();
		input.value = 'keys';
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		await wait( 300 );

		expect( shown( list ) ).toEqual( [ 'Found keys' ] );

		input.value = '';
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		await wait( 20 );

		expect( asked ).toEqual( [ 'keys', '' ] );
		expect( shown( list ) ).toHaveLength( 12 );
	} );
} );

describe( 'a picker without one', () => {
	test( 'waits for something to search on', async () => {
		const { input, list } = picker( false );

		input.focus();
		input.dispatchEvent( new MouseEvent( 'mousedown', { bubbles: true } ) );
		await wait( 20 );

		expect( asked ).toEqual( [] );
		expect( list.hidden ).toBe( true );

		input.value = '';
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		await wait( 300 );

		expect( asked ).toEqual( [] );
	} );
} );
