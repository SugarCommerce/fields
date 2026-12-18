/**
 * A file URL field in a repeater's row that takes several files at once
 * (`multiple` `rows`): the first is the row's, each of the others gets a row
 * of its own; and whatever is chosen is said with `field-kit:media-chosen`.
 */

import { beforeAll, expect, test, vi } from 'vitest';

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

/**
 * A stand-in for wp.media: a frame that hands back the files given when it
 * is asked what was selected.
 *
 * @param {Object[]} files What is "chosen".
 * @return {Object} The frame, its `select` run by `choose()`.
 */
function stubFrame( files ) {
	const frame = {
		select: null,
		asked: null,
		on( event, callback ) {
			if ( 'select' === event ) {
				frame.select = callback;
			}
		},
		state: () => ( {
			get: () => ( { toJSON: () => files } ),
		} ),
		open() {},
	};

	window.wp = {
		media: ( options ) => {
			frame.asked = options;

			return frame;
		},
	};

	return frame;
}

/**
 * A repeater of rows each with a title and a file address, one row drawn.
 *
 * @param {number} max The most rows; 0 for no limit.
 * @return {Element} The repeater.
 */
function repeater( max = 0 ) {
	const row = ( index ) =>
		`<li class="field-kit__repeater-row" data-index="${ index }">` +
		`<input name="tracks[${ index }][title]">` +
		`<div class="field-kit__media field-kit__media--file_url" data-returns="url" data-multiple="rows" data-mime-type="audio">` +
		`<input type="url" class="field-kit__media-value" name="tracks[${ index }][url]">` +
		`<button type="button" class="field-kit__media-choose">Choose</button></div></li>`;

	document.body.innerHTML =
		`<div class="field-kit__repeater" data-field-name="tracks"${ max ? ` data-max-rows="${ max }"` : '' }>` +
		`<ol class="field-kit__repeater-rows">${ row( 0 ) }</ol>` +
		`<template class="field-kit__repeater-template">${ row( -1 ) }</template></div>`;
	modules.init( document );

	return document.querySelector( '.field-kit__repeater' );
}

const files = [
	{ id: 11, url: 'https://a.test/one.mp3', title: 'One' },
	{ id: 12, url: 'https://a.test/two.mp3', title: 'Two' },
	{ id: 13, url: 'https://a.test/three.mp3', title: 'Three' },
];

test( 'three files chosen in a row: that row and two new ones, in order', () => {
	const wrap = repeater();
	const frame = stubFrame( files );
	const chosen = [];

	document.addEventListener( 'field-kit:media-chosen', ( event ) =>
		chosen.push( event.detail.attachment.id )
	);

	wrap.querySelector( '.field-kit__media-choose' ).click();

	expect( frame.asked.multiple ).toBe( 'add' );
	expect( frame.asked.library.type ).toBe( 'audio' );

	frame.select();

	const values = Array.from(
		wrap.querySelectorAll(
			'.field-kit__repeater-rows .field-kit__media-value'
		)
	).map( ( input ) => input.value );

	expect( values ).toEqual( files.map( ( file ) => file.url ) );
	expect( chosen ).toEqual( [ 11, 12, 13 ] );
	expect(
		Array.from(
			wrap.querySelectorAll(
				'.field-kit__repeater-rows .field-kit__media-value'
			)
		).map( ( input ) => input.name )
	).toEqual( [ 'tracks[0][url]', 'tracks[1][url]', 'tracks[2][url]' ] );
} );

test( 'a repeater that takes two: the third file is left out', () => {
	const wrap = repeater( 2 );
	const frame = stubFrame( files );

	wrap.querySelector( '.field-kit__media-choose' ).click();
	frame.select();

	expect(
		Array.from(
			wrap.querySelectorAll(
				'.field-kit__repeater-rows .field-kit__media-value'
			)
		).map( ( input ) => input.value )
	).toEqual( [ files[ 0 ].url, files[ 1 ].url ] );
} );

test( 'without `rows`, a field keeps the last of several to itself', () => {
	const wrap = repeater();
	const field = wrap.querySelector( '.field-kit__media' );
	const frame = stubFrame( files );

	field.dataset.multiple = '1';
	wrap.querySelector( '.field-kit__media-choose' ).click();
	frame.select();

	expect(
		wrap.querySelectorAll( '.field-kit__repeater-rows > li' ).length
	).toBe( 1 );
	expect( wrap.querySelector( '.field-kit__media-value' ).value ).toBe(
		files[ 2 ].url
	);
} );
