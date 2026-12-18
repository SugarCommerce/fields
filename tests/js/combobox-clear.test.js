/**
 * A remote picker cleared -- by its cross, or by the form acting on its
 * choice with `field-kit:clear` -- is the select it was drawn as: its one
 * empty option, chosen, so a form comparing what it holds with what it
 * was drawn with sees no change.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

vi.mock( '@wordpress/api-fetch', () => ( {
	default: () =>
		Promise.resolve( {
			results: [ { id: '99', text: 'Dusty Keys' } ],
			more: false,
		} ),
} ) );

let modules;

beforeAll( async () => {
	// jsdom lays nothing out, so has nothing to scroll.
	window.HTMLElement.prototype.scrollIntoView = () => {};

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
} );

/**
 * Let the timers and the answers run.
 *
 * @param {number} ms How long.
 */
const wait = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

/**
 * A remote picker with a product chosen in it.
 *
 * @return {Object} The select, the input and the cross.
 */
async function chosen() {
	document.body.innerHTML =
		'<label for="pick">Product</label>' +
		'<select id="pick" name="pick" class="field-kit__relational"' +
		' data-search-endpoint="https://a.test/wp-json/sugarcommerce-fields/v1/search"' +
		' data-search-source="products" data-min-chars="1">' +
		'<option value="">Find a product</option></select>';

	modules.Combobox.init( document );

	const select = document.getElementById( 'pick' );
	const input = document.querySelector( '.field-kit__combobox-input' );

	input.focus();
	input.value = 'dusty';
	input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	await wait( 300 );
	input.dispatchEvent(
		new KeyboardEvent( 'keydown', { key: 'ArrowDown', bubbles: true } )
	);
	input.dispatchEvent(
		new KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } )
	);

	expect( select.value ).toBe( '99' );

	return {
		select,
		input,
		cross: document.querySelector( '.field-kit__combobox-clear' ),
	};
}

/**
 * The select's options, as value and words.
 *
 * @param {HTMLSelectElement} select The select.
 * @return {string[]} Each `value:text`.
 */
const options = ( select ) =>
	Array.from( select.options ).map(
		( option ) => option.value + ':' + option.text
	);

describe( 'clearing a remote picker', () => {
	test( 'its cross leaves the empty option it was drawn with', async () => {
		const { select, input, cross } = await chosen();

		cross.click();

		expect( options( select ) ).toEqual( [ ':Find a product' ] );
		expect( select.value ).toBe( '' );
		expect( input.value ).toBe( '' );
	} );

	test( 'field-kit:clear does the same, and leaves the caret in the box', async () => {
		const { select, input } = await chosen();
		const heard = vi.fn();

		select.addEventListener( 'change', heard );
		input.blur();
		select.dispatchEvent( new Event( 'field-kit:clear' ) );

		expect( options( select ) ).toEqual( [ ':Find a product' ] );
		expect( heard ).toHaveBeenCalledTimes( 1 );
		expect( document.activeElement ).toBe( input );
	} );
} );
