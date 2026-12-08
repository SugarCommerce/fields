/**
 * A sortable of the caller's own rows (SortableType's `row`): the arrow
 * keys on a handle move a row and say so, an end says there is nowhere to
 * go, the switches keep `data-min` on, and the row that leads is the first
 * on that says `data-prefer`.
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
	vi.useRealTimers();
} );

/**
 * One row as SortableType draws it.
 *
 * @param {string}  key    Its key.
 * @param {string}  label  Its name.
 * @param {boolean} on     Whether it is switched on.
 * @param {boolean} prefer Whether it may lead.
 * @return {string} Its markup.
 */
function row( key, label, on, prefer ) {
	return (
		`<li class="field-kit__sortable-item field-kit__sortable-row${
			on ? '' : ' is-off'
		}" data-key="${ key }" data-label="${ label }"${
			prefer ? ' data-prefer="1"' : ''
		}>` +
		`<button type="button" class="field-kit__drag-handle" aria-label="Move ${ label }"></button>` +
		`<div class="field-kit__sortable-body">${ label }<span data-sortable-lead hidden>Default</span></div>` +
		`<input type="hidden" name="g[order][]" value="${ key }">` +
		`<div class="field-kit__sortable-on"><label class="field-kit__sortable-switch"><input type="checkbox" name="g[on][]" value="${ key }"${
			on ? ' checked' : ''
		}></label></div></li>`
	);
}

/**
 * The list, bound.
 *
 * @return {Element} The `<ol>`.
 */
function list() {
	document.body.innerHTML =
		'<form><div class="field-kit__sortable-rows">' +
		'<ol class="field-kit__sortable field-kit__sortable--rows" data-drag="lift" data-moved="%1$s moved to %2$s of %3$s." data-first="%s is already first." data-last="%s is already last." data-min="1" data-min-message="One stays on." data-lead="true">' +
		row( 'stripe', 'Stripe', true, false ) +
		row( 'paypal', 'PayPal', true, true ) +
		row( 'bank', 'Bank', false, true ) +
		'</ol><p class="field-kit__sortable-status" aria-live="assertive"></p></div></form>';

	modules.Reorder.init( document );

	return document.querySelector( 'ol' );
}

/**
 * The rows' keys, in order.
 *
 * @return {string[]} Them.
 */
const order = () =>
	Array.from(
		document.querySelectorAll( '.field-kit__sortable-row' ),
		( item ) => item.dataset.key
	);

/**
 * The order the form would send.
 *
 * @return {string[]} The keys.
 */
const posted = () =>
	new window.FormData( document.querySelector( 'form' ) ).getAll(
		'g[order][]'
	);

/**
 * What the list last said aloud.
 *
 * @return {string} The words.
 */
const said = () =>
	document.querySelector( '.field-kit__sortable-status' ).textContent;

/**
 * Which row shows its lead mark, a dash for each that does not.
 *
 * @return {string} The marks.
 */
const leads = () =>
	Array.from(
		document.querySelectorAll( '[data-sortable-lead]' ),
		( mark ) => ( mark.hidden ? '-' : mark.closest( 'li' ).dataset.key )
	).join( '' );

/**
 * Press a key on a row's handle.
 *
 * @param {string} key  The row.
 * @param {string} name The key.
 */
function press( key, name ) {
	const handle = document.querySelector(
		`[data-key="${ key }"] .field-kit__drag-handle`
	);

	handle.focus();
	handle.dispatchEvent(
		new window.KeyboardEvent( 'keydown', { key: name, bubbles: true } )
	);
}

describe( 'a sortable of rows', () => {
	test( 'the arrow keys move a row, said aloud, and the form is told', () => {
		vi.useFakeTimers();

		const ol = list();
		const changed = vi.fn();

		document
			.querySelector( 'form' )
			.addEventListener( 'field-kit:change', changed );

		press( 'stripe', 'ArrowDown' );
		vi.runAllTimers();

		expect( order() ).toEqual( [ 'paypal', 'stripe', 'bank' ] );
		expect( posted() ).toEqual( [ 'paypal', 'stripe', 'bank' ] );
		expect( said() ).toBe( 'Stripe moved to 2 of 3.' );
		expect( changed ).toHaveBeenCalledTimes( 1 );
		expect( document.activeElement ).toBe(
			ol.querySelector( '[data-key="stripe"] .field-kit__drag-handle' )
		);

		press( 'paypal', 'ArrowUp' );
		vi.runAllTimers();

		expect( order() ).toEqual( [ 'paypal', 'stripe', 'bank' ] );
		expect( said() ).toBe( 'PayPal is already first.' );
		expect( changed ).toHaveBeenCalledTimes( 1 );

		press( 'bank', 'ArrowDown' );
		vi.runAllTimers();

		expect( said() ).toBe( 'Bank is already last.' );
	} );

	test( 'the first on that may lead leads, after a move and a switch', () => {
		list();

		// Stripe is first but may not lead; PayPal may.
		expect( leads() ).toBe( '-paypal-' );

		press( 'bank', 'ArrowUp' );
		press( 'bank', 'ArrowUp' );

		// The bank leads no row while it is off.
		expect( order() ).toEqual( [ 'bank', 'stripe', 'paypal' ] );
		expect( leads() ).toBe( '--paypal' );

		const bank = document.querySelector(
			'[data-key="bank"] input[type="checkbox"]'
		);

		bank.click();

		expect( leads() ).toBe( 'bank--' );
		expect(
			document
				.querySelector( '[data-key="bank"]' )
				.classList.contains( 'is-off' )
		).toBe( false );
	} );

	test( 'the last one on stays on, with the list’s words', () => {
		vi.useFakeTimers();
		list();

		document
			.querySelector( '[data-key="stripe"] input[type="checkbox"]' )
			.click();

		expect(
			document
				.querySelector( '[data-key="stripe"]' )
				.classList.contains( 'is-off' )
		).toBe( true );

		const paypal = document.querySelector(
			'[data-key="paypal"] input[type="checkbox"]'
		);

		paypal.click();
		vi.runAllTimers();

		expect( paypal.checked ).toBe( true );
		expect( said() ).toBe( 'One stays on.' );
		expect( leads() ).toBe( '-paypal-' );
	} );
} );
