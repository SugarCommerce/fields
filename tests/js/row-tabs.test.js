/**
 * A row's own tabs, pressed without pressing those of the strip they stand
 * in, and still its own once the row is added and renumbered.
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
 * A strip of two tabs, as PanelTabs::render() draws a switch's.
 *
 * @param {string} id     Its base id.
 * @param {string} inside What its second panel holds.
 * @return {string} The markup.
 */
const strip = ( id, inside ) =>
	'<div class="field-kit__panel-tabs field-kit__panel-tabs--switch"><div class="field-kit__panel-tablist">' +
	`<button type="button" class="field-kit__panel-tab" id="${ id }-tab-a" aria-selected="true" aria-controls="${ id }-panel-a"></button>` +
	`<button type="button" class="field-kit__panel-tab" id="${ id }-tab-b" aria-selected="false" aria-controls="${ id }-panel-b"></button>` +
	`</div><div class="field-kit__panel-bodies"><div class="field-kit__panel-body" id="${ id }-panel-a">${ inside }</div>` +
	`<div class="field-kit__panel-body" id="${ id }-panel-b"></div></div></div>`;

describe( 'tabs inside a row', () => {
	test( 'are their own: the strip round them keeps its place', () => {
		document.body.innerHTML = strip( 'box', strip( 'prices_row0', '' ) );
		modules.PanelTabs.init( document );

		const hidden = ( id ) => document.getElementById( id ).hidden;

		document.getElementById( 'prices_row0-tab-b' ).click();

		expect( hidden( 'prices_row0-panel-a' ) ).toBe( true );
		expect( hidden( 'prices_row0-panel-b' ) ).toBe( false );
		expect( hidden( 'box-panel-a' ) ).toBe( false );
		expect( hidden( 'box-panel-b' ) ).toBe( true );
	} );

	test( 'still work in a row added and renumbered', () => {
		document.body.innerHTML =
			'<div class="field-kit__repeater" data-field-name="prices"><ol class="field-kit__repeater-rows"></ol>' +
			`<template class="field-kit__repeater-template"><li class="field-kit__repeater-row" data-index="-1">${ strip(
				'prices_row-1',
				'<input name="prices[-1][amount]">'
			) }</li></template></div>`;
		modules.init( document );

		const wrap = document.querySelector( '.field-kit__repeater' );
		const rows = wrap.querySelector( '.field-kit__repeater-rows' );

		modules.Repeater.add( wrap );
		modules.Repeater.add( wrap );
		rows.firstElementChild.remove();
		modules.Repeater.reindex( rows );

		const ids = Array.from( wrap.querySelectorAll( '[id]' ) ).map(
			( each ) => each.id
		);

		expect( new Set( ids ).size ).toBe( ids.length );

		rows.querySelectorAll( '.field-kit__panel-tab' )[ 1 ].click();

		const bodies = rows.querySelectorAll( '.field-kit__panel-body' );

		expect( [ bodies[ 0 ].hidden, bodies[ 1 ].hidden ] ).toEqual( [
			true,
			false,
		] );
	} );
} );
