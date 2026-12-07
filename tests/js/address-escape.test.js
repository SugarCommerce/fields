/**
 * The address field's escape(): safe in an attribute as well as in an
 * element, so a translated word with a quote in it cannot end one.
 */

import { describe, expect, test, vi } from 'vitest';

vi.mock( '@wordpress/api-fetch', () => ( {
	default: () => Promise.resolve( {} ),
} ) );

const { default: Address } =
	await import( '../../assets/js/fields/choices/address.js' );

describe( 'Address.escape', () => {
	test( 'escapes the quotes, the angle brackets and the ampersand', () => {
		expect(
			Address.escape( `"><img src=x onerror='alert(1)'> & more` )
		).toBe(
			'&quot;&gt;&lt;img src=x onerror=&#039;alert(1)&#039;&gt; &amp; more'
		);
	} );

	test( 'is safe inside an attribute', () => {
		const holder = document.createElement( 'div' );

		holder.innerHTML =
			'<span title="' + Address.escape( 'a" data-evil="1' ) + '"></span>';

		const span = holder.firstElementChild;

		expect( span.hasAttribute( 'data-evil' ) ).toBe( false );
		expect( span.getAttribute( 'title' ) ).toBe( 'a" data-evil="1' );
	} );

	test( 'takes anything, and nothing', () => {
		expect( Address.escape( undefined ) ).toBe( '' );
		expect( Address.escape( 42 ) ).toBe( '42' );
	} );
} );
