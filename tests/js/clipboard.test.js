/**
 * The clipboard module: the clipboard API on a secure page, the older way
 * on any other, and a selection for copying by hand.
 */

import { afterEach, expect, test, vi } from 'vitest';

import { copyText, selectText } from '../../assets/js/clipboard';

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
