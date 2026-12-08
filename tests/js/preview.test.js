/**
 * A preview: it follows the controls it names, asks a moment after typing
 * stops (at once for a choice), sends their values, and draws only the
 * latest answer.
 */

import { afterEach, beforeAll, expect, test, vi } from 'vitest';

const sent = vi.hoisted( () => ( { calls: [], answers: [] } ) );

vi.mock( '@wordpress/api-fetch', () => ( {
	default: ( options ) => {
		sent.calls.push( options );

		return sent.answers.shift() || Promise.resolve( { html: '' } );
	},
} ) );

let Preview;
let valuesOf;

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

	( { default: Preview, valuesOf } =
		await import( '../../assets/js/fields/structure/preview.js' ) );
} );

afterEach( () => {
	vi.useRealTimers();
	sent.calls = [];
	sent.answers = [];
} );

/**
 * A form: a name box under a settings array, a switch, a list of rules and
 * a preview that follows the first two.
 *
 * @return {Object} Its parts.
 */
const draw = () => {
	document.body.innerHTML =
		'<form>' +
		'<input name="settings[statement_name]" value="ACME">' +
		'<input type="checkbox" name="settings[statement_items]" value="1">' +
		'<textarea name="rules">a\nb</textarea>' +
		'<div class="field-kit__preview" data-preview="shop_statement" data-preview-watch=\'["statement_name","statement_items"]\' data-preview-wait="250"><p>First</p></div>' +
		'</form>';

	document.body.setAttribute(
		'data-field-kit-build',
		'sugarcommerce-fields'
	);
	Preview.init( document );

	return {
		name: document.querySelector( 'input[name$="[statement_name]"]' ),
		items: document.querySelector( 'input[type="checkbox"]' ),
		rules: document.querySelector( 'textarea' ),
		preview: document.querySelector( '.field-kit__preview' ),
	};
};

/**
 *
 */
const flush = () => new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

test( 'typing asks once it pauses, with every value it follows', async () => {
	vi.useFakeTimers();

	const { name, preview } = draw();

	sent.answers.push( Promise.resolve( { html: '<p>ACME SHOP</p>' } ) );
	name.value = 'ACME SHOP';
	name.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	name.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );

	expect( sent.calls ).toHaveLength( 0 );
	vi.advanceTimersByTime( 250 );
	expect( sent.calls ).toHaveLength( 1 );

	const call = sent.calls[ 0 ];

	expect( call.method ).toBe( 'POST' );
	expect( call.url ).toBe(
		'https://a.test/wp-json/sugarcommerce-fields/v1/preview'
	);
	expect( JSON.parse( call.body ) ).toEqual( {
		name: 'shop_statement',
		values: { statement_name: 'ACME SHOP', statement_items: '' },
	} );

	vi.useRealTimers();
	await flush();
	expect( preview.innerHTML ).toBe( '<p>ACME SHOP</p>' );
} );

test( 'a switch asks at once; what it does not follow asks nothing', async () => {
	const { items, rules } = draw();

	rules.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
	expect( sent.calls ).toHaveLength( 0 );

	items.checked = true;
	items.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	expect( sent.calls ).toHaveLength( 1 );
	expect( JSON.parse( sent.calls[ 0 ].body ).values.statement_items ).toBe(
		'1'
	);
} );

test( 'only the latest answer is drawn', async () => {
	const { items, preview } = draw();
	let late;

	sent.answers.push(
		new Promise( ( resolve ) => ( late = resolve ) ),
		Promise.resolve( { html: '<p>Now</p>' } )
	);

	items.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	items.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	await flush();
	expect( preview.innerHTML ).toBe( '<p>Now</p>' );

	late( { html: '<p>Before</p>' } );
	await flush();
	expect( preview.innerHTML ).toBe( '<p>Now</p>' );
} );

test( 'a set of choices gives the chosen one; nothing chosen is empty', () => {
	document.body.innerHTML =
		'<form><input type="radio" name="kind" value="a"><input type="radio" name="kind" value="b" checked><select name="type"><option value="ip" selected>IP</option></select></form>';

	expect(
		valuesOf( document.querySelector( 'form' ), [ 'kind', 'type', 'what' ] )
	).toEqual( { kind: 'b', type: 'ip', what: '' } );
} );
