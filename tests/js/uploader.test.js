/**
 * The uploader (assets/js/uploader.js), on markup as Uploader::markup()
 * draws it: a tile for each file, what cannot be taken said on its tile,
 * the count against the limit, taking a file off, and the files already
 * there.
 */

import { beforeAll, beforeEach, describe, expect, test, vi } from 'vitest';

beforeAll( async () => {
	window.URL.createObjectURL = () => 'blob:picture';
	window.URL.revokeObjectURL = () => {};

	await import( '../../assets/js/uploader.js' );
} );

beforeEach( () => {
	document.body.innerHTML =
		'<form><div class="sugarcommerce-uploader" data-sugarcommerce-uploader="sugarcommerce-uploader" data-max-files="2" data-max-size="1000" data-accept="image/*,application/pdf" data-endpoint="" data-field="file" data-existing="[]"' +
		' data-messages="' +
		JSON.stringify( {
			count: '%1$s of %2$s',
			remove: 'Remove %s',
			too_big: 'Too big.',
			wrong: 'Not a type that can be added here.',
			too_many: 'Only 2 files can be added.',
			removed: '%s removed',
		} ).replace( /"/g, '&quot;' ) +
		'" data-remove-icon="&lt;svg class=&quot;x&quot;&gt;&lt;/svg&gt;">' +
		'<div class="sugarcommerce-uploader__zone" data-sugarcommerce-uploader-zone><p><span class="sugarcommerce-uploader__label">Add files</span> <span class="sugarcommerce-uploader__hint">Drag them here.</span></p>' +
		'<button type="button" data-sugarcommerce-uploader-browse>Browse</button><input type="file" data-sugarcommerce-uploader-input></div>' +
		'<ul data-sugarcommerce-uploader-tiles></ul><p data-sugarcommerce-uploader-count></p><p role="status" data-sugarcommerce-uploader-status></p></div></form>';

	kit().init();
} );

/**
 * This copy's uploaders, as another script finds them.
 *
 * @return {Object} `init` and `get`.
 */
const kit = () =>
	window.SugarCommerceFields[ 'sugarcommerce-uploader' ].uploader;

/**
 * Choose files, as the browse dialog would.
 *
 * @param {File[]} files The files.
 */
function choose( files ) {
	const input = document.querySelector(
		'[data-sugarcommerce-uploader-input]'
	);

	Object.defineProperty( input, 'files', {
		value: files,
		configurable: true,
	} );
	input.dispatchEvent( new Event( 'change' ) );
}

/**
 * A file, as the browser hands one over.
 *
 * @param {string} name Its name.
 * @param {string} type Its MIME type.
 * @param {number} size How many bytes.
 * @return {File} The file.
 */
const file = ( name, type, size = 10 ) =>
	new File( [ 'x'.repeat( size ) ], name, { type } );

/**
 * The tiles drawn.
 *
 * @return {Element[]} In order.
 */
const tiles = () =>
	Array.from( document.querySelectorAll( '.sugarcommerce-uploader__tile' ) );

describe( 'two copies of the kit', () => {
	test( 'a box another copy drew is left to it', () => {
		document.body.insertAdjacentHTML(
			'beforeend',
			'<div data-sugarcommerce-uploader="other-plugin-uploader"><input type="file" data-sugarcommerce-uploader-input></div>'
		);
		kit().init();

		const theirs = document.querySelector(
			'[data-sugarcommerce-uploader="other-plugin-uploader"]'
		);

		expect( theirs.classList.contains( 'is-ready' ) ).toBe( false );
		expect( kit().get( theirs ) ).toBeUndefined();
	} );
} );

describe( 'the uploader', () => {
	test( 'is set up once, and hides the plain input', () => {
		const root = document.querySelector( '[data-sugarcommerce-uploader]' );

		expect( root.classList.contains( 'is-ready' ) ).toBe( true );
		expect(
			document.querySelector( '[data-sugarcommerce-uploader-input]' )
				.hidden
		).toBe( true );
		expect( kit().get( root ) ).toBe( kit().get( root ) );
	} );

	test( 'a tile for each file, and what cannot be taken is said on its tile', () => {
		choose( [
			file( 'cover.png', 'image/png' ),
			file( 'notes.txt', 'text/plain' ),
			file( 'huge.pdf', 'application/pdf', 2000 ),
			file( 'sheet.pdf', 'application/pdf' ),
			file( 'third.pdf', 'application/pdf' ),
		] );

		expect(
			tiles().map(
				( tile ) =>
					tile.querySelector( '.sugarcommerce-uploader__error' )
						.textContent
			)
		).toEqual( [
			'',
			'Not a type that can be added here.',
			'Too big.',
			'',
			'Only 2 files can be added.',
		] );
		expect(
			document.querySelector( '[data-sugarcommerce-uploader-count]' )
				.textContent
		).toBe( '2 of 2' );
		expect(
			document.querySelector( '[data-sugarcommerce-uploader-browse]' )
				.disabled
		).toBe( true );
		expect(
			kit()
				.get(
					document.querySelector( '[data-sugarcommerce-uploader]' )
				)
				.files()
				.map( ( one ) => one.name )
		).toEqual( [ 'cover.png', 'sheet.pdf' ] );
	} );

	test( 'a tile taken off says so, with the icon it was handed', () => {
		const root = document.querySelector( '[data-sugarcommerce-uploader]' );
		const changed = vi.fn();

		root.addEventListener( 'sugarcommerce-uploader:change', changed );
		choose( [ file( 'sheet.pdf', 'application/pdf' ) ] );

		const remove = tiles()[ 0 ].querySelector(
			'.sugarcommerce-uploader__remove'
		);

		expect( remove.getAttribute( 'aria-label' ) ).toBe(
			'Remove sheet.pdf'
		);
		expect( remove.querySelector( 'svg.x' ) ).not.toBeNull();

		remove.click();

		expect( tiles() ).toHaveLength( 0 );
		expect( changed ).toHaveBeenCalledTimes( 2 );
	} );

	test( 'a file already there is shown, and taking it off names it', () => {
		const root = document.querySelector( '[data-sugarcommerce-uploader]' );
		const removed = vi.fn();

		root.addEventListener( 'sugarcommerce-uploader:remove', ( event ) =>
			removed( event.detail.id )
		);
		kit()
			.get( root )
			.addExisting( [
				{ id: 41, url: 'https://a.test/one.jpg', name: 'one.jpg' },
			] );

		expect( tiles()[ 0 ].classList.contains( 'is-done' ) ).toBe( true );

		tiles()[ 0 ].querySelector( '.sugarcommerce-uploader__remove' ).click();

		expect( removed ).toHaveBeenCalledWith( 41 );
	} );
} );
