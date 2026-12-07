/**
 * The save bar's "Unsaved changes": said while the form differs from what
 * was saved, and taken back when it is put back -- a choice changed and
 * changed back, a switch flipped twice, a row dragged away and back.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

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

afterEach( () => {
	document.body.innerHTML = '';
} );

/**
 * Wait for the bar's timer to run.
 *
 * @return {Promise} Settled after 5ms.
 */
const tick = () => new Promise( ( resolve ) => setTimeout( resolve, 5 ) );

/**
 * A settings form with a choice, a switch and two rows.
 *
 * @return {Object} Its parts.
 */
async function page() {
	const row = ( index, id ) =>
		`<li class="field-kit__repeater-row" data-index="${ index }">` +
		`<input type="hidden" name="s[badges][${ index }][id]" value="${ id }" />` +
		`<input type="checkbox" name="s[badges][${ index }][on]" value="1" checked />` +
		'</li>';

	document.body.innerHTML =
		'<div class="field-kit__settings--modern"><form>' +
		'<select name="s[per]"><option value="1" selected>1</option><option value="2">2</option></select>' +
		'<div class="field-kit__repeater" data-field-name="s[badges]"><ol class="field-kit__repeater-rows">' +
		row( 0, 'sale' ) +
		row( 1, 'new' ) +
		'</ol></div>' +
		'<div class="field-kit__settings-savebar"><span class="field-kit__settings-status">Saved</span></div>' +
		'</form></div>';

	modules.SettingsBar.init( document.body );
	await tick();

	return {
		form: document.querySelector( 'form' ),
		status: document.querySelector( '.field-kit__settings-status' ),
		select: document.querySelector( 'select' ),
		list: document.querySelector( '.field-kit__repeater-rows' ),
	};
}

/**
 * Change a control and let the bar look.
 *
 * @param {Element} control The control.
 * @param {string}  type    The event.
 */
async function fire( control, type = 'change' ) {
	control.dispatchEvent( new Event( type, { bubbles: true } ) );
	await tick();
}

describe( 'the save bar', () => {
	test( 'says unsaved only while the form differs from what was saved', async () => {
		const { status, select } = await page();

		select.value = '2';
		await fire( select );

		expect( status.textContent ).toBe( 'Unsaved changes' );
		expect( status.classList.contains( 'is-unsaved' ) ).toBe( true );

		select.value = '1';
		await fire( select );

		expect( status.textContent ).toBe( 'Saved' );
		expect( status.classList.contains( 'is-unsaved' ) ).toBe( false );
	} );

	test( 'a switch flipped twice is no change', async () => {
		const { status } = await page();
		const box = document.querySelector( 'input[type="checkbox"]' );

		box.checked = false;
		await fire( box );
		expect( status.textContent ).toBe( 'Unsaved changes' );

		box.checked = true;
		await fire( box );
		expect( status.textContent ).toBe( 'Saved' );
	} );

	test( 'a row dragged away and back is no change', async () => {
		const { status, list } = await page();

		list.insertBefore( list.children[ 1 ], list.children[ 0 ] );
		modules.Repeater.reindex( list );
		await tick();

		expect( status.textContent ).toBe( 'Unsaved changes' );

		list.insertBefore( list.children[ 1 ], list.children[ 0 ] );
		modules.Repeater.reindex( list );
		await tick();

		expect( status.textContent ).toBe( 'Saved' );
	} );
} );
