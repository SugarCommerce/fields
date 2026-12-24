/**
 * Folds in a repeater's rows: what each holds, said after its heading, and
 * one a toggle opens. And a control with another's joined to it, read as
 * its own.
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
		'sugarcommerce-fields': { i18n: {}, icons: {} },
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
 * A fold's heading, as Rows::render_folds() draws one.
 *
 * @param {string} text Its template.
 * @return {string} Markup.
 */
function says( text ) {
	const parts = JSON.stringify( [ { text: [ text ], when: [] } ] );

	return `<span class="field-kit__repeater-fold-summary" data-summary='${ parts }' data-none="None"></span>`;
}

/**
 * Change a control as somebody typing in it does.
 *
 * @param {string} selector The control.
 * @param {string} value    Its new value.
 */
function type( selector, value ) {
	const input = document.querySelector( selector );

	input.value = value;
	input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
}

describe( 'what a fold holds', () => {
	test( 'is said after its heading, and again as it changes', () => {
		document.body.innerHTML =
			'<ol class="field-kit__repeater-rows"><li class="field-kit__repeater-row"><div class="field-kit__repeater-fold">' +
			says( '{message}' ) +
			'<div data-field-key="message" class="field-kit__field"><textarea></textarea></div></div></li></ol>';

		modules.init( document );

		const said = document.querySelector(
			'.field-kit__repeater-fold-summary'
		);

		expect( said.textContent ).toBe( 'None' );
		expect( said.classList.contains( 'is-none' ) ).toBe( true );

		type( 'textarea', 'Thanks for buying!' );

		expect( said.textContent ).toBe( 'Thanks for buying!' );
		expect( said.classList.contains( 'is-none' ) ).toBe( false );
	} );

	test( 'counts the rows of a list in it, as they come and go', async () => {
		document.body.innerHTML =
			'<ol class="field-kit__repeater-rows"><li class="field-kit__repeater-row"><div class="field-kit__repeater-fold">' +
			says( '{files|count}' ) +
			'<div data-field-key="files" class="field-kit__field"><ol class="field-kit__repeater-rows" id="files">' +
			'<li class="field-kit__repeater-row"><input type="hidden" value="a.zip" /></li>' +
			'<li class="field-kit__repeater-row"><input type="text" value="" /><input type="checkbox" value="1" /></li>' +
			'</ol></div></div></li></ol>';

		modules.init( document );

		const said = document.querySelector(
			'.field-kit__repeater-fold-summary'
		);

		// The second has nothing in it: a box not ticked is nothing.
		expect( said.textContent ).toBe( '1' );

		type( 'input[type="text"]', 'b.zip' );
		expect( said.textContent ).toBe( '2' );

		document.querySelector( '#files' ).replaceChildren();

		await vi.waitFor( () => expect( said.textContent ).toBe( 'None' ) );
	} );

	test( 'counts the lines written in it, not the empty ones', () => {
		document.body.innerHTML =
			'<ol class="field-kit__repeater-rows"><li class="field-kit__repeater-row"><div class="field-kit__repeater-fold">' +
			says( '{features|count}' ) +
			'<div data-field-key="features" class="field-kit__field"><textarea></textarea></div></div></li></ol>';

		modules.init( document );

		const said = document.querySelector(
			'.field-kit__repeater-fold-summary'
		);

		expect( said.textContent ).toBe( 'None' );

		type( 'textarea', '40 one-shots\n\n  \nRoyalty free\n' );
		expect( said.textContent ).toBe( '2' );
	} );
} );

test( 'a toggle opens its fold, which can then be closed and opened', () => {
	document.body.innerHTML =
		'<div class="field-kit__accordion field-kit__repeater-fold field-kit__repeater-fold--switch">' +
		'<h4><button class="privacy-settings-accordion-trigger" aria-expanded="false" aria-controls="inside" type="button" disabled></button></h4>' +
		'<div class="field-kit__repeater-fold-switch"><input type="checkbox" /></div>' +
		'<div id="inside" class="field-kit__repeater-fold-panel" hidden></div></div>';

	modules.init( document );

	const panel = document.querySelector( '.field-kit__repeater-fold-panel' );
	const trigger = document.querySelector( 'button' );
	const toggle = document.querySelector( 'input' );
	const state = () => [
		trigger.disabled,
		trigger.getAttribute( 'aria-expanded' ),
		panel.hidden,
	];

	toggle.click();
	expect( state() ).toEqual( [ false, 'true', false ] );

	// Closed, with the toggle left as it is.
	trigger.click();
	expect( state() ).toEqual( [ false, 'false', true ] );
	expect( toggle.checked ).toBe( true );

	trigger.click();
	expect( state() ).toEqual( [ false, 'true', false ] );

	toggle.click();
	expect( state() ).toEqual( [ true, 'false', true ] );
} );

test( 'a control is read as its own, not as the one joined to it', () => {
	document.body.innerHTML =
		'<div class="field-kit__field" id="amount" data-field-key="amount"><div class="field-kit__joined">' +
		'<div class="field-kit__joined-control"><input type="text" value="12" /></div>' +
		'<div class="field-kit__field" id="unit" data-field-key="unit"><select><option value="">Forever</option><option value="year" selected>Years</option></select></div>' +
		'</div></div>';

	const field = document.querySelector( '#amount' );
	const unit = document.querySelector( '#unit' );

	expect( modules.Repeater.shown( field ) ).toBe( '12' );
	expect( modules.Conditions.read( field ) ).toBe( '12' );
	expect( modules.Repeater.shown( unit ) ).toBe( 'Years' );
	expect( modules.Conditions.read( unit ) ).toBe( 'year' );
} );

test( 'a fold is put away with all in it, and a field in it keeps its own condition', () => {
	const shown = ( key, value ) =>
		`data-conditions='${ JSON.stringify( [
			{ field: key, operator: '=', value },
		] ) }'`;

	document.body.innerHTML =
		'<ol class="field-kit__repeater-rows"><li class="field-kit__repeater-row">' +
		'<div class="field-kit__field" data-field-key="interval"><input id="interval" value="" /></div>' +
		`<div class="field-kit__repeater-fold" data-field-key="sale" ${ shown(
			'interval',
			''
		) }>` +
		'<div class="field-kit__field" data-field-key="kind"><input id="kind" value="cut" /></div>' +
		`<div class="field-kit__field" data-field-key="amount" ${ shown(
			'kind',
			'cut'
		) }><input id="amount" /></div>` +
		'</div></li></ol>';

	modules.init( document );

	const at = ( id ) => document.querySelector( '#' + id ).disabled;
	const fold = document.querySelector( '.field-kit__repeater-fold' );
	const state = () => [ fold.hidden, at( 'kind' ), at( 'amount' ) ];

	expect( state() ).toEqual( [ false, false, false ] );

	// Put away, twice over: its own condition still holds, and nothing in
	// it is sent.
	type( '#interval', 'month' );
	type( '#interval', 'year' );
	expect( state() ).toEqual( [ true, true, true ] );

	type( '#interval', '' );
	expect( state() ).toEqual( [ false, false, false ] );

	type( '#kind', 'none' );
	type( '#interval', 'month' );
	type( '#interval', '' );
	expect( state() ).toEqual( [ false, false, true ] );
} );
