/**
 * The clipboard module: the clipboard API on a secure page, the older way
 * on any other, and a selection for copying by hand.
 */

import { afterEach, expect, test, vi } from 'vitest';

import { copyOnClick, copyText, selectText } from '../../assets/js/clipboard';

afterEach( () => {
	vi.unstubAllGlobals();
	delete window.navigator.clipboard;
} );

test( 'a secure page writes through the clipboard API', async () => {
	const writeText = vi.fn( () => Promise.resolve() );

	Object.defineProperty( window.navigator, 'clipboard', {
		value: { writeText },
		configurable: true,
	} );
	vi.stubGlobal( 'isSecureContext', true );

	expect( await copyText( 'KEY-123' ) ).toBe( true );
	expect( writeText ).toHaveBeenCalledWith( 'KEY-123' );

	writeText.mockImplementation( () => Promise.reject( new Error( 'no' ) ) );
	expect( await copyText( 'KEY-123' ) ).toBe( false );
} );

test( 'any other page copies a selected box, then takes it away', async () => {
	vi.stubGlobal( 'isSecureContext', false );

	let copied = '';

	document.execCommand = vi.fn( () => {
		copied =
			document.activeElement?.value ??
			document.querySelector( 'textarea' ).value;
		return true;
	} );

	expect( await copyText( 'Log line' ) ).toBe( true );
	expect( copied ).toBe( 'Log line' );
	expect( document.querySelector( 'textarea' ) ).toBe( null );

	document.execCommand = vi.fn( () => {
		throw new Error( 'refused' );
	} );
	expect( await copyText( 'x' ) ).toBe( false );
} );

test( 'selecting puts the element in the selection', () => {
	document.body.innerHTML = '<code>ABCD-1234</code>';

	selectText( document.querySelector( 'code' ) );

	expect( window.getSelection().toString() ).toBe( 'ABCD-1234' );
} );

test( 'a copy button copies its value, says "Copied" for a moment, and puts its words back', async () => {
	vi.useFakeTimers();

	const writeText = vi.fn( () => Promise.resolve() );

	Object.defineProperty( window.navigator, 'clipboard', {
		value: { writeText },
		configurable: true,
	} );
	vi.stubGlobal( 'isSecureContext', true );
	document.body.innerHTML =
		'<p><code>KEY-9</code><button data-key="KEY-9" data-copied="Copied"><span class="label">Copy</span></button></p>';

	const said = [];
	const stop = copyOnClick( document, {
		selector: '[data-key]',
		value: ( button ) => button.dataset.key,
		label: '.label',
		announce: ( words ) => said.push( words ),
		copiedFor: 1000,
	} );
	// A second copy of the package on the page: the click is copied once.
	const again = copyOnClick( document, { selector: '[data-key]' } );
	const button = document.querySelector( 'button' );

	button.click();
	await vi.advanceTimersByTimeAsync( 0 );

	expect( writeText ).toHaveBeenCalledTimes( 1 );
	expect( writeText ).toHaveBeenCalledWith( 'KEY-9' );
	expect( button.classList ).toContain( 'is-copied' );
	expect( button.textContent ).toBe( 'Copied' );
	expect( said ).toEqual( [ 'Copied' ] );

	await vi.advanceTimersByTimeAsync( 1000 );
	expect( button.classList ).not.toContain( 'is-copied' );
	expect( button.textContent ).toBe( 'Copy' );

	// Refused: what the caller names is selected instead.
	writeText.mockImplementation( () => Promise.reject( new Error( 'no' ) ) );
	stop();
	again();
	copyOnClick( document, {
		selector: '[data-key]',
		value: ( b ) => b.dataset.key,
		fallback: ( b ) => b.parentElement.querySelector( 'code' ),
	} );
	button.click();
	await vi.advanceTimersByTimeAsync( 0 );

	expect( window.getSelection().toString() ).toBe( 'KEY-9' );
	expect( button.classList ).not.toContain( 'is-copied' );
	vi.useRealTimers();
} );
