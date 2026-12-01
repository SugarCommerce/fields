/**
 * A field's `data-conditions` on the page: every entry must hold, and an
 * `any` entry holds when one of its groups holds whole -- PHP's
 * Conditions::are_met(), read off the controls as they change.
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

// "Turnstile or hCaptcha, or reCAPTCHA but not v3", as PHP normalises it.
const COLOURS = [
	{
		any: [
			[
				{
					field: 'service',
					operator: 'in',
					value: [ 'turnstile', 'hcaptcha' ],
				},
			],
			[
				{ field: 'service', operator: '=', value: 'recaptcha' },
				{ field: 'version', operator: '!=', value: 'v3' },
			],
		],
	},
];

/**
 * Two selects and a field that follows them.
 *
 * @param {string} service The service chosen.
 * @param {string} version The version kept.
 * @param {Array}  when    The follower's conditions.
 * @return {Element} The follower's wrapper.
 */
function page( service, version, when = COLOURS ) {
	const select = ( key, options, chosen ) =>
		`<div class="field-kit__field" data-field-key="${ key }"><select name="${ key }">${ options
			.map(
				( one ) =>
					`<option value="${ one }"${
						one === chosen ? ' selected' : ''
					}>${ one }</option>`
			)
			.join( '' ) }</select></div>`;

	document.body.innerHTML = `<form>${ select(
		'service',
		[ 'off', 'turnstile', 'recaptcha', 'hcaptcha' ],
		service
	) }${ select(
		'version',
		[ 'v2_checkbox', 'v2_invisible', 'v3' ],
		version
	) }<div class="field-kit__field" data-field-key="theme" data-conditions='${ JSON.stringify(
		when
	) }'><select name="theme"><option>auto</option></select></div></form>`;

	modules.Conditions.init( document.querySelector( 'form' ) );

	return document.querySelector( '[data-field-key="theme"]' );
}

/**
 * Choose a value, as somebody would.
 *
 * @param {string} key   The select's name.
 * @param {string} value The value.
 */
function choose( key, value ) {
	const select = document.querySelector( `[name="${ key }"]` );

	select.value = value;
	select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

describe( 'an any group on the page', () => {
	test( 'is shown by either group, whatever the other field keeps', () => {
		const theme = page( 'turnstile', 'v3' );

		expect( theme.hidden ).toBe( false );

		choose( 'service', 'hcaptcha' );
		expect( theme.hidden ).toBe( false );
	} );

	test( 'needs every condition of a group, and hides and disables the field when no group holds', () => {
		const theme = page( 'recaptcha', 'v2_checkbox' );

		expect( theme.hidden ).toBe( false );

		choose( 'version', 'v3' );
		expect( theme.hidden ).toBe( true );
		expect( theme.querySelector( 'select' ).disabled ).toBe( true );

		choose( 'version', 'v2_invisible' );
		expect( theme.hidden ).toBe( false );
		expect( theme.querySelector( 'select' ).disabled ).toBe( false );

		choose( 'service', 'off' );
		expect( theme.hidden ).toBe( true );
	} );

	test( 'sits beside other conditions, which hold as well', () => {
		const theme = page( 'turnstile', 'v2_checkbox', [
			{ field: 'version', operator: '=', value: 'v2_checkbox' },
			...COLOURS,
		] );

		expect( theme.hidden ).toBe( false );

		choose( 'version', 'v2_invisible' );
		expect( theme.hidden ).toBe( true );
	} );
} );

describe( 'Conditions.met', () => {
	const read = ( values ) => ( key ) => values[ key ] ?? null;

	test( 'reads groups as alternatives and nests', () => {
		const nested = [
			{
				any: [
					[ { field: 'a', operator: '>', value: 5 } ],
					[
						{
							any: [
								[ { field: 'c', operator: '=', value: 1 } ],
							],
						},
					],
				],
			},
		];

		expect( modules.Conditions.met( nested, read( { a: '6' } ) ) ).toBe(
			true
		);
		expect( modules.Conditions.met( nested, read( { c: '1' } ) ) ).toBe(
			true
		);
		expect(
			modules.Conditions.met( nested, read( { a: '5', c: '0' } ) )
		).toBe( false );
	} );

	test( 'an empty list holds, and the plain list is AND as it was', () => {
		expect( modules.Conditions.met( [], read( {} ) ) ).toBe( true );
		expect(
			modules.Conditions.met(
				[
					{ field: 'a', operator: '=', value: 1 },
					{ field: 'b', operator: '=', value: 2 },
				],
				read( { a: '1', b: '3' } )
			)
		).toBe( false );
	} );
} );
