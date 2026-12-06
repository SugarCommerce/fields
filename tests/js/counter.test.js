/**
 * A count follows what is typed: the bar on the control at once, the words
 * for assistive technology once typing pauses.
 *
 * Rendered by PHP with the saved value's length and then left to the
 * script, which is the half the PHP suite cannot reach.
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
 * Draw a field as Markup::counter() does, bind it and return its parts.
 *
 * @param {string} control The control's markup, with any wrapper.
 * @param {string} extra   Attributes for the region.
 * @return {{input: Element, region: Element}} The control and its words.
 */
function draw( control, extra = '' ) {
	document.body.innerHTML =
		control +
		`<span class="field-kit__count screen-reader-text" id="demo__count" data-counter aria-live="polite"${ extra }>0 of 8 characters</span>` +
		'<p class="description">Below the control.</p>';

	modules.Counter.init( document );

	return {
		input: document.querySelector( 'input, textarea' ),
		region: document.querySelector( '[data-counter]' ),
	};
}

/**
 * Type a value, as the browser reports it.
 *
 * @param {Element} input The control.
 * @param {string}  value Its new value.
 */
function type( input, value ) {
	input.value = value;
	input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
}

describe( 'Counter', () => {
	test( 'the bar moves at once and the words wait for a pause', () => {
		vi.useFakeTimers();

		const { input, region } = draw(
			'<input id="demo" maxlength="8" class="field-kit__counted" style="--field-kit-fill:0" aria-describedby="demo__count">'
		);

		type( input, 'hell' );

		expect( input.style.getPropertyValue( '--field-kit-fill' ) ).toBe(
			'0.5'
		);
		expect( input.dataset.countState ).toBeUndefined();
		expect( region.textContent ).toBe( '0 of 8 characters' );

		vi.advanceTimersByTime( 500 );
		type( input, 'hello' );
		vi.advanceTimersByTime( 500 );

		// Still typing: nothing said yet.
		expect( region.textContent ).toBe( '0 of 8 characters' );

		vi.advanceTimersByTime( modules.Counter.PAUSE );

		expect( region.textContent ).toBe( '5 of 8 characters' );
	} );

	test( 'it warns near the limit and stops at it', () => {
		vi.useFakeTimers();

		const { input, region } = draw( '<input maxlength="8">' );

		type( input, 'hello w' );
		expect( input.dataset.countState ).toBe( 'near' );

		type( input, 'hello wo' );
		expect( input.dataset.countState ).toBe( 'full' );
		expect( input.style.getPropertyValue( '--field-kit-fill' ) ).toBe(
			'1'
		);

		vi.advanceTimersByTime( modules.Counter.PAUSE );
		expect( region.textContent ).toBe(
			'8 of 8 characters. Limit reached.'
		);

		// Back under: the state goes with it.
		type( input, 'hi' );
		expect( input.dataset.countState ).toBeUndefined();
		expect( input.style.getPropertyValue( '--field-kit-fill' ) ).toBe(
			'0.25'
		);

		type( input, '' );
		expect( input.style.getPropertyValue( '--field-kit-fill' ) ).toBe(
			'0'
		);
	} );

	test( 'characters, as PHP counted them, not code units', () => {
		const { input, region } = draw( '<input maxlength="8">' );

		type( input, '\u{1F600}\u{1F600}' );
		modules.Counter.announce( region, input );

		expect( region.textContent ).toBe( '2 of 8 characters' );
	} );

	test( 'a soft limit fills towards it and warns past it', () => {
		const { input, region } = draw(
			'<textarea></textarea>',
			' data-soft="4"'
		);

		type( input, 'abc' );
		expect( input.style.getPropertyValue( '--field-kit-fill' ) ).toBe(
			'0.75'
		);
		expect( input.dataset.countState ).toBeUndefined();

		type( input, 'abcde' );
		expect( input.dataset.countState ).toBe( 'soft' );
		modules.Counter.announce( region, input );
		expect( region.textContent ).toBe(
			'5 of 4 characters suggested. Longer than suggested.'
		);
	} );

	test( 'with both limits the words name both', () => {
		expect( modules.Counter.text( 3, 160, 60 ) ).toBe(
			'3 of 60 characters suggested, 160 at most'
		);
		expect( modules.Counter.text( 9, 8, 0 ) ).toBe(
			'9 of 8 characters. Over the limit.'
		);
		expect( modules.Counter.state( 160, 160, 60 ) ).toBe( 'full' );
	} );

	test( 'it finds its control through an affix wrapper', () => {
		const { input } = draw(
			'<span class="field-kit__adorned"><input maxlength="8"><span class="field-kit__adornment" aria-hidden="true">px</span></span>'
		);

		type( input, 'abcd' );

		expect( input.style.getPropertyValue( '--field-kit-fill' ) ).toBe(
			'0.5'
		);
	} );

	test( 'binding twice listens once', () => {
		vi.useFakeTimers();

		const { input, region } = draw( '<input maxlength="8">' );
		const spy = vi.spyOn( modules.Counter, 'update' );

		modules.Counter.init( document );
		type( input, 'a' );

		expect( spy ).toHaveBeenCalledTimes( 1 );
		spy.mockRestore();

		vi.advanceTimersByTime( modules.Counter.PAUSE );
		expect( region.textContent ).toBe( '1 of 8 characters' );
	} );
} );
