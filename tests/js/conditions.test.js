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

// What PHP draws for a secret with something stored: the box, always empty,
// and the mark that says "remove it", sent only once Remove is pressed.
const SECRET = `<div class="field-kit__field" data-field-key="secret" data-conditions='[{"field":"service","operator":"=","value":"turnstile"}]'>
	<span class="field-kit__password"><span class="field-kit__password-box">
		<input type="password" name="opt[secret]" value="" />
		<input type="hidden" class="field-kit__password-clear" name="opt[__clear][secret]" value="1" disabled />
		<button type="button" class="field-kit__password-remove" data-remove-label="Remove" data-undo-label="Keep" data-pending="Will be removed"></button>
	</span></span></div>`;

/**
 * A select and the controls that follow it.
 *
 * @param {string} follower The follower's markup.
 * @return {Function} What the form would send, as the names in it.
 */
function following( follower ) {
	document.body.innerHTML = `<form>
		<div class="field-kit__field" data-field-key="service"><select name="service"><option>turnstile</option><option>off</option></select></div>
		${ follower }</form>`;

	modules.init( document.body );

	return () => [
		...new window.FormData( document.querySelector( 'form' ) ).keys(),
	];
}

describe( 'a control the page drew disabled', () => {
	test( 'a stored secret is not marked for removal by being shown', () => {
		const sent = following( SECRET );

		expect( sent() ).toEqual( [ 'service', 'opt[secret]' ] );

		// Hidden and shown again, and after a change to anything else.
		choose( 'service', 'off' );
		expect( sent() ).toEqual( [ 'service' ] );

		choose( 'service', 'turnstile' );
		expect( sent() ).toEqual( [ 'service', 'opt[secret]' ] );
	} );

	test( 'Remove still marks it, hidden and shown again too, and Undo takes the mark away', () => {
		const sent = following( SECRET );
		const button = document.querySelector( '.field-kit__password-remove' );
		const marked = [ 'service', 'opt[secret]', 'opt[__clear][secret]' ];

		button.click();
		expect( sent() ).toEqual( marked );

		choose( 'service', 'off' );
		expect( sent() ).toEqual( [ 'service' ] );

		choose( 'service', 'turnstile' );
		expect( sent() ).toEqual( marked );

		button.click();
		expect( sent() ).toEqual( [ 'service', 'opt[secret]' ] );
	} );

	test( 'a locked field stays locked when its condition holds', () => {
		const sent = following(
			`<div class="field-kit__field" data-field-key="key" data-conditions='[{"field":"service","operator":"=","value":"turnstile"}]'><input type="text" name="key" disabled /></div>`
		);

		choose( 'service', 'off' );
		choose( 'service', 'turnstile' );

		expect( sent() ).toEqual( [ 'service' ] );
	} );

	test( 'a hidden field copied with its row is opened when its copy is shown', () => {
		const sent = following( SECRET );

		choose( 'service', 'off' );

		const copy = document
			.querySelector( '[data-field-key="secret"]' )
			.cloneNode( true );

		document.querySelector( 'form' ).append( copy );
		copy.querySelector( '[type="password"]' ).name = 'opt[copy]';

		choose( 'service', 'turnstile' );

		expect( sent() ).toEqual( [ 'service', 'opt[secret]', 'opt[copy]' ] );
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
