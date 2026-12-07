/**
 * A switch: drawn by PHP with every panel showing, so it reads without the
 * script; taken over here, one panel shows at a time and the arrow keys move
 * between the segments.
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
 * One tab and its panel, as PanelTabs::render() draws a switch's.
 *
 * @param {string}  slug     Its slug.
 * @param {boolean} selected Whether it is open first.
 * @return {string[]} The tab, and the panel.
 */
function pair( slug, selected ) {
	return [
		`<button class="field-kit__panel-tab" type="button" id="k-tab-${ slug }" role="tab" aria-selected="${ selected }" aria-controls="k-panel-${ slug }" tabindex="${ selected ? 0 : -1 }">${ slug }</button>`,
		`<div class="field-kit__panel-body${
			selected ? ' is-selected' : ''
		}" id="k-panel-${ slug }" role="tabpanel" aria-labelledby="k-tab-${ slug }" tabindex="0"><h3 class="field-kit__panel-heading">${ slug }</h3><input name="${ slug }_key" value="${ slug }"></div>`,
	];
}

/**
 * A switch of test and live, live open first, bound.
 *
 * @return {Element} The switch.
 */
function draw() {
	const testPair = pair( 'test', false );
	const livePair = pair( 'live', true );

	document.body.innerHTML =
		'<form><div class="field-kit__panel-tabs field-kit__panel-tabs--switch" data-tabs="k">' +
		`<div class="field-kit__panel-tablist" role="tablist" aria-orientation="horizontal">${ testPair[ 0 ] }${ livePair[ 0 ] }</div>` +
		`<div class="field-kit__panel-bodies">${ testPair[ 1 ] }${ livePair[ 1 ] }</div>` +
		'</div></form>';

	modules.PanelTabs.init( document );

	return document.querySelector( '.field-kit__panel-tabs' );
}

describe( 'a switch', () => {
	test( 'taken over, it shows the panel the server chose and hides the rest', () => {
		const wrap = draw();

		expect( wrap.classList.contains( 'is-enhanced' ) ).toBe( true );
		expect( document.getElementById( 'k-panel-live' ).hidden ).toBe(
			false
		);
		expect( document.getElementById( 'k-panel-test' ).hidden ).toBe( true );
	} );

	test( 'the arrow keys move between segments, and both sets stay in the form', () => {
		draw();

		const live = document.getElementById( 'k-tab-live' );

		live.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft', bubbles: true } )
		);

		const first = document.getElementById( 'k-tab-test' );

		expect( document.activeElement ).toBe( first );
		expect( first.getAttribute( 'aria-selected' ) ).toBe( 'true' );
		expect( first.tabIndex ).toBe( 0 );
		expect( live.tabIndex ).toBe( -1 );
		expect( document.getElementById( 'k-panel-test' ).hidden ).toBe(
			false
		);
		expect(
			document
				.getElementById( 'k-panel-test' )
				.classList.contains( 'is-selected' )
		).toBe( true );
		expect( document.getElementById( 'k-panel-live' ).hidden ).toBe( true );

		const sent = new FormData( document.querySelector( 'form' ) );

		expect( sent.get( 'test_key' ) ).toBe( 'test' );
		expect( sent.get( 'live_key' ) ).toBe( 'live' );
	} );
} );
