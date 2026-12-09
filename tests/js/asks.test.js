/**
 * The field kit's questions, asked in the page (the dialog module) and not
 * with the browser's confirm(): an action button's `confirm`, its yes in
 * the button's own words, red for one that takes something away, and run
 * only on yes; and the guard's, a promise of yes or no about changes that
 * would be lost.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

const asked = vi.fn();

vi.mock( '@wordpress/api-fetch', () => ( {
	default: ( options ) => asked( options ),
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
			i18n: { leave: 'Leave', stay: 'Stay' },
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
	asked.mockReset();
} );

/**
 * Wait long enough for the script's debounced work to run.
 *
 * @return {Promise} Settled after 80ms.
 */
const tick = () => new Promise( ( resolve ) => setTimeout( resolve, 80 ) );

/**
 * The dialog on show.
 *
 * @return {HTMLDialogElement|null} It, or null.
 */
const dialog = () => document.querySelector( 'dialog.sugarcommerce-dialog' );

describe( 'action button', () => {
	test( 'asks in the page, in its own words, and runs only on yes', async () => {
		asked.mockResolvedValue( { success: true, message: 'Released.' } );

		document.body.innerHTML =
			'<div class="field-kit__field"><div class="field-kit__action-wrap">' +
			'<button type="button" class="field-kit__button--delete" data-endpoint="https://a.test/x" data-action="deactivate" data-confirm="Deactivate this licence on this site?">Deactivate</button>' +
			'<span class="spinner"></span><span class="field-kit__action-status" aria-live="polite"></span></div></div>';

		modules.ActionButton.init( document.body );
		await tick();

		const button = document.querySelector( 'button' );

		button.click();
		await tick();

		// Once, though the page and the field both listen.
		expect( document.querySelectorAll( 'dialog' ) ).toHaveLength( 1 );
		expect( asked ).not.toHaveBeenCalled();
		expect( dialog().querySelector( 'h2' ).textContent ).toBe(
			'Deactivate this licence on this site?'
		);

		const accept = dialog().querySelector(
			'.sugarcommerce-dialog__accept'
		);

		expect( accept.textContent ).toBe( 'Deactivate' );
		expect( accept.classList ).toContain( 'is-destructive' );

		// No: nothing is sent.
		dialog().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		await tick();
		expect( asked ).not.toHaveBeenCalled();
		expect( dialog() ).toBeNull();

		// Yes: sent once.
		button.click();
		await tick();
		dialog().querySelector( '.sugarcommerce-dialog__accept' ).click();
		await tick();
		expect( asked ).toHaveBeenCalledTimes( 1 );
		expect( JSON.parse( asked.mock.calls[ 0 ][ 0 ].body ).action ).toBe(
			'deactivate'
		);
	} );

	test( 'a button with no question runs straight away', async () => {
		asked.mockResolvedValue( { success: true } );

		document.body.innerHTML =
			'<div class="field-kit__field"><button type="button" data-endpoint="https://a.test/x" data-action="check">Check</button>' +
			'<span aria-live="polite"></span></div>';

		modules.ActionButton.init( document.body );
		await tick();
		document.querySelector( 'button' ).click();
		await tick();

		expect( dialog() ).toBeNull();
		expect( asked ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'guard', () => {
	test( 'changes that would be lost: Leave or Stay, in the page', async () => {
		document.body.innerHTML =
			'<form data-fk-guard data-field-kit-build="sugarcommerce-fields"><input name="title" value="Old"></form>';

		const form = document.querySelector( 'form' );

		modules.Guard.init( document.body );
		await tick();
		form.querySelector( 'input' ).value = 'New';
		form.querySelector( 'input' ).dispatchEvent(
			new window.Event( 'input', { bubbles: true } )
		);
		await tick();

		expect( modules.Guard.dirty( form ) ).toBe( true );

		const stay = modules.Guard.confirm( form );
		const accept = dialog().querySelector(
			'.sugarcommerce-dialog__accept'
		);

		expect( accept.textContent ).toBe( 'Leave' );
		expect( accept.classList ).toContain( 'is-destructive' );
		expect(
			dialog().querySelector( '.sugarcommerce-dialog__cancel' )
				.textContent
		).toBe( 'Stay' );

		dialog().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		expect( await stay ).toBe( false );

		const leave = modules.Guard.confirm( form );

		dialog().querySelector( '.sugarcommerce-dialog__accept' ).click();
		expect( await leave ).toBe( true );
	} );
} );
