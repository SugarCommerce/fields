/**
 * Attachments: a list of files drawn as tiles -- the rules a new tile is
 * drawn by, and what the buttons, the inline input and the menu do.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

vi.mock( '@wordpress/api-fetch', () => ( {
	default: () => Promise.resolve( {} ),
} ) );

let modules;
let helpers;

const RULES = {
	kinds: { archive: [ 'zip' ], pdf: [ 'pdf' ], image: [ 'jpg' ] },
	icons: {
		file: '<svg data-kind="file"></svg>',
		archive: '<svg data-kind="archive"></svg>',
		pdf: '<svg data-kind="pdf"></svg>',
	},
	locations: {
		storage: { label: 'Storage', prefixes: [ 's3://' ] },
		local: {
			label: 'This server',
			prefixes: [ 'https://shop.test/uploads/private/' ],
			plain: true,
		},
		media: {
			label: 'Media library',
			prefixes: [ 'https://shop.test/uploads/' ],
			pictures: true,
		},
		link: { label: 'Link' },
	},
	media: 'media',
	paths: true,
	protocols: [ 's3' ],
	sources: { bucket: [ 's3' ] },
	strings: {
		remove: 'Remove %s',
		change: 'Change %s',
		reorder: 'Reorder %s, {position} of {total}',
		invalid: 'Not a file.',
		replace: 'Replace…',
		editPath: 'Edit path',
		addPath: 'Add',
		savePath: 'Save',
	},
};

/**
 * A tile, as AttachmentsType draws one.
 *
 * @param {number} index Its row.
 * @param {string} path  Its path.
 * @param {string} name  Its name.
 * @param {string} kind  Its kind.
 * @param {string} where Where it is kept.
 * @return {string} Markup.
 */
function row( index, path, name, kind, where ) {
	return (
		`<li class="field-kit__repeater-row" data-index="${ index }">` +
		'<div class="field-kit__repeater-fields"><div class="field-kit__field">' +
		`<div class="field-kit__attachment" data-kind="${ kind }" data-source="${ where }" data-name="${ name }">` +
		`<input type="hidden" class="field-kit__attachment-path" name="files[${ index }][path]" value="${ path }" />` +
		`<button type="button" class="field-kit__attachment-body" title="${ name }">` +
		'<span class="field-kit__attachment-icon"></span>' +
		'<span class="field-kit__attachment-text"><span class="field-kit__attachment-name">' +
		'<span class="field-kit__attachment-name-start"></span><span class="field-kit__attachment-name-end"></span></span>' +
		'<span class="field-kit__attachment-meta"></span></span></button>' +
		'</div></div></div>' +
		'<div class="field-kit__repeater-actions">' +
		'<button type="button" class="field-kit__drag-handle field-kit__repeater-handle" data-label-template="Reorder row, {position} of {total}"></button>' +
		'<button type="button" class="button-link field-kit__repeater-remove" data-action="remove"></button>' +
		'</div></li>'
	);
}

/**
 * A list, as AttachmentsType draws one.
 *
 * @param {string[][]} rows `[ path, name, kind, where ]` each.
 * @return {Element} The list.
 */
function draw( rows ) {
	document.body.innerHTML =
		'<div class="field-kit__repeater field-kit__attachments" data-field-name="files">' +
		`<ol class="field-kit__repeater-rows" data-empty="${ rows.length ? 'false' : 'true' }">` +
		rows.map( ( one, index ) => row( index, ...one ) ).join( '' ) +
		'</ol>' +
		`<p class="field-kit__repeater-empty description"${ rows.length ? ' hidden' : '' }>No files yet.</p>` +
		'<span class="field-kit__repeater-status screen-reader-text"></span>' +
		`<template class="field-kit__repeater-template">${ row( -1, '', '', 'file', '' ) }</template>` +
		`<div class="field-kit__attachments-bar" data-attachments='${ JSON.stringify( RULES ) }'>` +
		'<div class="field-kit__attachments-buttons">' +
		'<span class="field-kit__media field-kit__media--file_url field-kit__attachments-picker" data-returns="url">' +
		'<input type="hidden" class="field-kit__media-value" />' +
		'<button type="button" class="button field-kit__media-choose">Add file</button>' +
		'<button type="button" class="button field-kit__media-source" data-source="bucket"><span>Choose from the bucket</span></button>' +
		'</span>' +
		'<button type="button" class="button field-kit__attachments-insert" aria-expanded="false">Insert from URL</button>' +
		'</div></div></div>';

	const wrap = document.querySelector( '.field-kit__attachments' );

	modules.init( document );

	return wrap;
}

/**
 * The attachment tiles on the page, in order.
 *
 * @return {Element[]} The tiles.
 */
const tiles = () =>
	Array.from(
		document.querySelectorAll(
			'.field-kit__repeater-rows .field-kit__attachment'
		)
	);

/**
 * Choose a file, as the media window or a source does: its address into
 * the picker's input.
 *
 * @param {string} path The address.
 */
function choose( path ) {
	const input = document.querySelector(
		'.field-kit__attachments-picker .field-kit__media-value'
	);

	input.value = path;
	input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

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
	window.CSS = window.CSS || {};
	window.CSS.escape = window.CSS.escape || ( ( value ) => value );

	document.body.setAttribute(
		'data-field-kit-build',
		'sugarcommerce-fields'
	);

	await import( '../../assets/js/field-kit.js' );

	modules = window.SugarCommerceFields[ 'sugarcommerce-fields' ].modules;
	helpers = await import( '../../assets/js/fields/media/attachments.js' );
} );

afterEach( () => {
	modules.Snackbar.dismiss();
	document.body.innerHTML = '';
	delete window.sugarcommerceFileSources;
} );

describe( 'the rules a new tile is drawn by', () => {
	test( 'a name, its kind and where it is kept', () => {
		expect(
			helpers.nameOf( 'https://cdn.test/a/kit%20pack.zip?x=1', {} )
		).toBe( 'kit pack.zip' );
		expect( helpers.kindOf( 'Manual.PDF', RULES.kinds ) ).toBe( 'pdf' );
		expect( helpers.kindOf( 'README', RULES.kinds ) ).toBe( 'file' );
		expect( helpers.splitName( 'deep-house-kit.zip' ) ).toEqual( [
			'deep-house-kit',
			'.zip',
		] );
		expect(
			helpers.splitName( 'a-long-name-with-no-extension-x' )
		).toEqual( [ 'a-long-name-with-no-exten', 'sion-x' ] );

		const where = ( path ) => helpers.locationOf( path, RULES.locations );

		expect( where( 's3://bucket/kit.zip' ) ).toBe( 'storage' );
		expect( where( 'http://shop.test/uploads/private/kit.zip' ) ).toBe(
			'local'
		);
		expect( where( 'packs/kit.zip' ) ).toBe( 'local' );
		expect( where( 'https://shop.test/uploads/2026/kit.zip' ) ).toBe(
			'media'
		);
		expect( where( 'https://cdn.test/kit.zip' ) ).toBe( 'link' );
	} );

	test( 'what may be typed', () => {
		expect( helpers.isPath( 'https://cdn.test/kit.zip', RULES ) ).toBe(
			true
		);
		expect( helpers.isPath( 'https://', RULES ) ).toBe( false );
		expect( helpers.isPath( 's3://bucket/kit.zip', RULES ) ).toBe( true );
		expect( helpers.isPath( 's3://bucket', RULES ) ).toBe( false );
		expect( helpers.isPath( 'ftp://host/kit.zip', RULES ) ).toBe( false );
		expect( helpers.isPath( 'packs/kit.zip', RULES ) ).toBe( true );
		expect(
			helpers.isPath( 'packs/kit.zip', { ...RULES, paths: false } )
		).toBe( false );
	} );
} );

describe( 'a list of attachments', () => {
	test( 'names its rows after their files', () => {
		draw( [ [ 's3://b/kit.zip', 'kit.zip', 'archive', 'storage' ] ] );

		expect(
			document
				.querySelector( '.field-kit__repeater-remove' )
				.getAttribute( 'aria-label' )
		).toBe( 'Remove kit.zip' );
		expect(
			document
				.querySelector( '.field-kit__repeater-handle' )
				.getAttribute( 'aria-label' )
		).toBe( 'Reorder kit.zip, 1 of 1' );
		expect(
			document
				.querySelector( '.field-kit__attachment-body' )
				.getAttribute( 'aria-description' )
		).toBe( 'Change kit.zip' );
	} );

	test( 'a file chosen becomes a tile, and the same file twice is one', () => {
		const wrap = draw( [] );
		const heard = [];

		wrap.addEventListener( 'change', ( event ) => {
			if ( event.target.matches( '.field-kit__attachment-path' ) ) {
				heard.push( event.target.value );
			}
		} );

		choose( 'https://shop.test/uploads/2026/cover.jpg' );
		choose( 'https://shop.test/uploads/private/Manual-for-everything.pdf' );
		choose( 'https://shop.test/uploads/2026/cover.jpg' );

		expect( tiles().map( ( tile ) => tile.dataset.name ) ).toEqual( [
			'cover.jpg',
			'Manual-for-everything.pdf',
		] );

		const [ picture, pdf ] = tiles();

		expect( picture.dataset.source ).toBe( 'media' );
		expect( picture.querySelector( 'img' ).getAttribute( 'src' ) ).toBe(
			'https://shop.test/uploads/2026/cover.jpg'
		);
		expect( pdf.dataset.kind ).toBe( 'pdf' );
		expect( pdf.dataset.source ).toBe( 'local' );
		expect(
			pdf.querySelector( '.field-kit__attachment-icon' ).innerHTML
		).toBe( RULES.icons.pdf );
		expect(
			pdf.querySelector( '.field-kit__attachment-meta' ).textContent
		).toBe( 'This server' );
		expect(
			pdf.querySelector( '.field-kit__attachment-name-end' ).textContent
		).toBe( '.pdf' );
		expect( pdf.querySelector( '.field-kit__attachment-path' ).name ).toBe(
			'files[1][path]'
		);

		// A plugin keeping more about a file hears each one arrive.
		expect( heard ).toEqual( [
			'https://shop.test/uploads/2026/cover.jpg',
			'https://shop.test/uploads/private/Manual-for-everything.pdf',
		] );

		// The picker's own input is only a way in.
		expect(
			document.querySelector(
				'.field-kit__attachments-picker .field-kit__media-value'
			).value
		).toBe( '' );
	} );

	test( '"Insert from URL" checks what is typed before adding it', () => {
		draw( [] );

		document.querySelector( '.field-kit__attachments-insert' ).click();

		const input = document.querySelector(
			'.field-kit__attachments-editor-input'
		);

		expect( document.activeElement ).toBe( input );
		expect(
			document.querySelector( '.field-kit__attachments-buttons' ).hidden
		).toBe( true );

		input.value = 'ftp://host/kit.zip';
		input.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'Enter', bubbles: true } )
		);

		expect( tiles() ).toHaveLength( 0 );
		expect(
			document.querySelector( '.field-kit__attachments-editor-error' )
				.textContent
		).toBe( 'Not a file.' );
		expect( input.getAttribute( 'aria-invalid' ) ).toBe( 'true' );

		input.value = 's3://bucket/packs/kit.zip';
		document
			.querySelector( '.field-kit__attachments-editor-submit' )
			.click();

		expect( tiles().map( ( tile ) => tile.dataset.source ) ).toEqual( [
			'storage',
		] );
		expect(
			document.querySelector( '.field-kit__attachments-editor' )
		).toBe( null );
		expect( document.activeElement ).toBe(
			document.querySelector( '.field-kit__attachment-body' )
		);
	} );

	test( 'a typed file is changed by typing; Escape puts the input away and stops there', () => {
		draw( [
			[ 'https://cdn.test/kit.zip', 'kit.zip', 'archive', 'link' ],
		] );

		const outside = vi.fn();

		document.addEventListener( 'keydown', outside );
		document.querySelector( '.field-kit__attachment-body' ).click();

		const rowEl = document.querySelector( '.field-kit__repeater-row' );
		const input = rowEl.querySelector(
			'.field-kit__attachments-editor-input'
		);

		expect( rowEl.classList.contains( 'is-editing' ) ).toBe( true );
		expect( input.value ).toBe( 'https://cdn.test/kit.zip' );

		input.value = 'https://cdn.test/other.pdf';
		rowEl.querySelector( '.field-kit__attachments-editor-submit' ).click();

		expect( tiles()[ 0 ].dataset.name ).toBe( 'other.pdf' );
		expect( rowEl.classList.contains( 'is-editing' ) ).toBe( false );

		document.querySelector( '.field-kit__attachment-body' ).click();
		rowEl
			.querySelector( '.field-kit__attachments-editor-input' )
			.dispatchEvent(
				new KeyboardEvent( 'keydown', { key: 'Escape', bubbles: true } )
			);

		expect( rowEl.classList.contains( 'is-editing' ) ).toBe( false );
		expect( outside ).not.toHaveBeenCalled();

		document.removeEventListener( 'keydown', outside );
	} );

	test( 'a picked file asks: Replace… opens its picker for that tile', () => {
		window.sugarcommerceFileSources = {
			bucket: { label: 'Bucket', pick: () => Promise.resolve( null ) },
		};

		draw( [
			[
				'https://shop.test/uploads/2026/a.zip',
				'a.zip',
				'archive',
				'media',
			],
			[ 's3://b/b.zip', 'b.zip', 'archive', 'storage' ],
		] );

		const chose = vi.fn();
		const sourced = vi.fn();

		document
			.querySelector( '.field-kit__media-choose' )
			.addEventListener( 'click', chose );
		document
			.querySelector( '.field-kit__media-source' )
			.addEventListener( 'click', sourced );

		// From the library: a menu, its first item focused.
		const [ first, second ] = document.querySelectorAll(
			'.field-kit__attachment-body'
		);

		first.click();

		const items = document.querySelectorAll(
			'.field-kit__attachments-menu-item'
		);

		expect(
			Array.from( items ).map( ( item ) => item.textContent )
		).toEqual( [ 'Replace…', 'Edit path' ] );
		expect( document.activeElement ).toBe( items[ 0 ] );
		expect( first.getAttribute( 'aria-expanded' ) ).toBe( 'true' );

		items[ 0 ].click();

		expect( chose ).toHaveBeenCalledTimes( 1 );
		expect( document.querySelector( '.field-kit__attachments-menu' ) ).toBe(
			null
		);

		// What the window chose replaces that tile, in its place.
		choose( 'https://shop.test/uploads/2026/new.zip' );

		expect( tiles().map( ( tile ) => tile.dataset.name ) ).toEqual( [
			'new.zip',
			'b.zip',
		] );

		// From the bucket: through the bucket's button.
		second.click();
		document.querySelector( '.field-kit__attachments-menu-item' ).click();

		expect( sourced ).toHaveBeenCalledTimes( 1 );
	} );

	test( 'a storage address with no source to have picked it is typed', () => {
		draw( [ [ 's3://b/b.zip', 'b.zip', 'archive', 'storage' ] ] );

		document.querySelector( '.field-kit__attachment-body' ).click();

		expect( document.querySelector( '.field-kit__attachments-menu' ) ).toBe(
			null
		);
		expect(
			document.querySelector( '.field-kit__attachments-editor-input' )
		).not.toBe( null );
	} );

	test( 'the last tile removed sends focus to "Add file"', () => {
		draw( [
			[ 'https://cdn.test/kit.zip', 'kit.zip', 'archive', 'link' ],
		] );

		document.querySelector( '.field-kit__repeater-remove' ).click();

		expect( tiles() ).toHaveLength( 0 );
		expect( document.activeElement ).toBe(
			document.querySelector( '.field-kit__media-choose' )
		);
	} );
} );
