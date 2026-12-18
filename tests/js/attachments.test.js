/**
 * Attachments: a list of files -- the rules a new one is drawn by, the name
 * one is given, and files dropped on the list.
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
	strings: {
		remove: 'Remove %s',
		rename: 'Rename %s',
		reorder: 'Reorder %s, {position} of {total}',
		uploading: 'Uploading {name} {percent}%',
		failed: '%s could not be uploaded.',
		tooLarge: '%s is too large.',
	},
};

/**
 * A file's row, as AttachmentsType draws one.
 *
 * @param {number} index Its row.
 * @param {string} path  Its path.
 * @param {string} name  Its name.
 * @param {string} kind  Its kind.
 * @param {string} where Where it is kept.
 * @param {string} under What is drawn under the file: its checkboxes.
 * @return {string} Markup.
 */
function row( index, path, name, kind, where, under = '' ) {
	return (
		`<li class="field-kit__repeater-row" data-index="${ index }">` +
		'<div class="field-kit__repeater-fields"><div class="field-kit__field">' +
		`<div class="field-kit__attachment" data-kind="${ kind }" data-source="${ where }" data-name="${ name }">` +
		`<input type="hidden" class="field-kit__attachment-path" name="files[${ index }][path]" value="${ path }" />` +
		'<div class="field-kit__attachment-body"><span class="field-kit__attachment-icon"></span>' +
		'<div class="field-kit__attachment-text">' +
		`<span class="field-kit__attachment-name" title="${ name }">` +
		'<span class="field-kit__attachment-name-start"></span><span class="field-kit__attachment-name-end"></span></span>' +
		`<input type="text" class="field-kit__attachment-label" name="files[${ index }][label]" value="" placeholder="${ name }" hidden />` +
		`<span class="field-kit__attachment-meta"><span class="field-kit__attachment-file" hidden>${ name }</span>` +
		'<span class="field-kit__attachment-details"></span></span></div>' +
		'<button type="button" class="button-link field-kit__attachment-rename"></button></div>' +
		under +
		'</div></div></div>' +
		'<div class="field-kit__repeater-actions">' +
		'<button type="button" class="field-kit__drag-handle field-kit__repeater-handle" data-label-template="Reorder row, {position} of {total}"></button>' +
		'<button type="button" class="button-link field-kit__repeater-remove" data-action="remove"></button>' +
		'</div></li>'
	);
}

/**
 * A list's markup, as AttachmentsType draws one.
 *
 * @param {Array[]} rows     `[ path, name, kind, where, under ]` each.
 * @param {Object}  rules    What the bar hands the script.
 * @param {string}  template What is under the file in the blank row.
 * @return {string} Markup.
 */
function list( rows, rules = RULES, template = '' ) {
	return (
		'<div class="field-kit__repeater field-kit__attachments" data-field-name="files">' +
		`<ol class="field-kit__repeater-rows" data-empty="${ rows.length ? 'false' : 'true' }">` +
		rows.map( ( one, index ) => row( index, ...one ) ).join( '' ) +
		'</ol>' +
		`<p class="field-kit__repeater-empty description"${ rows.length ? ' hidden' : '' }>No files yet.</p>` +
		'<span class="field-kit__repeater-status screen-reader-text"></span>' +
		`<template class="field-kit__repeater-template">${ row( -1, '', '', 'file', '', template ) }</template>` +
		`<div class="field-kit__attachments-bar" data-attachments='${ JSON.stringify( rules ) }'>` +
		'<span class="field-kit__media field-kit__media--file_url field-kit__attachments-picker" data-returns="url" data-multiple="1" data-upload-params=\'{"private":"1"}\'>' +
		'<input type="hidden" class="field-kit__media-value" />' +
		'<button type="button" class="button-link field-kit__media-choose">Add files</button>' +
		'<span class="field-kit__attachments-drop" hidden>or drop them here</span>' +
		'</span>' +
		'<p class="field-kit__attachments-progress" hidden></p>' +
		'<p class="field-kit__attachments-error" hidden></p>' +
		'</div></div>'
	);
}

/**
 * A list on the page, as AttachmentsType draws one.
 *
 * @param {string[][]} rows `[ path, name, kind, where ]` each.
 * @return {Element} The list.
 */
function draw( rows ) {
	document.body.innerHTML = list( rows );

	const wrap = document.querySelector( '.field-kit__attachments' );

	modules.init( document );

	return wrap;
}

/**
 * The files on the page, in order.
 *
 * @return {Element[]} The files.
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
	delete window._wpPluploadSettings;
	vi.unstubAllGlobals();
} );

describe( 'the rules a new file is drawn by', () => {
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
				.querySelector( '.field-kit__attachment-rename' )
				.getAttribute( 'aria-label' )
		).toBe( 'Rename kit.zip' );
	} );

	test( 'a file chosen becomes a row, and the same file twice is one', () => {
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
			pdf.querySelector( '.field-kit__attachment-details' ).textContent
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

	test( 'several chosen at once are each added, with their size', () => {
		draw( [] );

		const chosen = [
			{
				id: 1,
				url: 'https://shop.test/uploads/2026/a.zip',
				filesizeHumanReadable: '12 MB',
			},
			{ id: 2, url: 'https://shop.test/uploads/2026/b.zip' },
		];
		let picked;
		const frame = {
			on: ( type, heard ) => {
				picked = 'select' === type ? heard : picked;
			},
			open: () => {},
			state: () => ( { get: () => ( { toJSON: () => chosen } ) } ),
		};
		const media = vi.fn( () => frame );

		vi.stubGlobal( 'wp', { media } );

		document.querySelector( '.field-kit__media-choose' ).click();
		picked();

		expect( media.mock.calls[ 0 ][ 0 ].multiple ).toBe( 'add' );
		expect(
			tiles().map(
				( tile ) =>
					tile.querySelector( '.field-kit__attachment-details' )
						.textContent
			)
		).toEqual( [ '12 MB · Media library', 'Media library' ] );
	} );

	test( 'a name is written in place: kept by Enter, put back by Escape', () => {
		draw( [ [ 's3://b/kit.zip', 'kit.zip', 'archive', 'storage' ] ] );

		const outside = vi.fn();
		const [ file ] = tiles();
		const box = file.querySelector( '.field-kit__attachment-label' );
		const pencil = file.querySelector( '.field-kit__attachment-rename' );
		const name = () =>
			file.querySelector( '.field-kit__attachment-name' ).textContent;
		const own = file.querySelector( '.field-kit__attachment-file' );
		const press = ( key ) => {
			const event = new KeyboardEvent( 'keydown', {
				key,
				bubbles: true,
				cancelable: true,
			} );

			box.dispatchEvent( event );

			return event;
		};

		document.addEventListener( 'keydown', outside );

		pencil.click();

		expect( box.hidden ).toBe( false );
		expect( document.activeElement ).toBe( box );

		box.value = 'The whole kit';

		// Not the form's Enter, nor the panel's Escape.
		expect( press( 'Enter' ).defaultPrevented ).toBe( true );
		expect( box.hidden ).toBe( true );
		expect( document.activeElement ).toBe( pencil );
		expect( name() ).toBe( 'The whole kit' );
		expect( own.hidden ).toBe( false );

		pencil.click();
		box.value = 'Something else';
		press( 'Escape' );

		expect( box.value ).toBe( 'The whole kit' );
		expect( name() ).toBe( 'The whole kit' );
		expect( outside ).not.toHaveBeenCalled();

		// Emptied, it is called what it is again.
		pencil.click();
		box.value = '';
		box.blur();

		expect( box.hidden ).toBe( true );
		expect( name() ).toBe( 'kit.zip' );
		expect( own.hidden ).toBe( true );

		document.removeEventListener( 'keydown', outside );
	} );

	test( 'a name written from somewhere else is said at once', () => {
		draw( [ [ 's3://b/kit.zip', 'kit.zip', 'archive', 'storage' ] ] );

		const box = document.querySelector(
			'.field-kit__repeater-rows .field-kit__attachment-label'
		);

		box.value = 'The whole kit';
		box.dispatchEvent( new Event( 'input', { bubbles: true } ) );

		expect(
			tiles()[ 0 ].querySelector( '.field-kit__attachment-name' )
				.textContent
		).toBe( 'The whole kit' );
	} );

	test( 'the last file removed sends focus to "Add files"', () => {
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

describe( 'files dropped on the list', () => {
	/**
	 * Drop files on the list.
	 *
	 * @param {File[]} files The files.
	 * @return {Event} The drop.
	 */
	function drop( files ) {
		const event = new Event( 'drop', { bubbles: true, cancelable: true } );

		event.dataTransfer = { types: [ 'Files' ], files };
		document
			.querySelector( '.field-kit__attachments-bar' )
			.dispatchEvent( event );

		return event;
	}

	/**
	 * WordPress's uploader as the page is told of it, and a server that
	 * answers each file in turn.
	 *
	 * @param {Object[]} answers What it says to each.
	 * @return {FormData[]} What it was sent.
	 */
	function server( answers ) {
		const sent = [];

		window._wpPluploadSettings = {
			defaults: {
				url: 'https://shop.test/wp-admin/async-upload.php',
				filters: { max_file_size: '10b' },
				multipart_params: {
					action: 'upload-attachment',
					_wpnonce: 'n',
				},
			},
		};

		vi.stubGlobal(
			'XMLHttpRequest',
			class {
				upload = { addEventListener: () => {} };
				heard = {};

				addEventListener( type, heard ) {
					this.heard[ type ] = heard;
				}

				open( method, url ) {
					this.url = url;
				}

				send( body ) {
					sent.push( body );
					this.responseText = JSON.stringify( answers.shift() );
					this.heard.load();
				}
			}
		);

		return sent;
	}

	test( 'each is uploaded as the media window would, and added', async () => {
		const sent = server( [
			{
				success: true,
				data: {
					url: 'https://shop.test/uploads/private/a.zip',
					filesizeHumanReadable: '5 B',
				},
			},
			{ success: false, data: { message: 'Not that kind.' } },
		] );

		draw( [] );

		const error = document.querySelector( '.field-kit__attachments-error' );

		expect(
			document.querySelector( '.field-kit__attachments-drop' ).hidden
		).toBe( false );
		expect(
			drop( [
				new File( [ 'hello' ], 'a.zip' ),
				new File( [ 'hello' ], 'b.exe' ),
				new File( [ 'hello hello hello' ], 'c.zip' ),
			] ).defaultPrevented
		).toBe( true );

		await vi.waitFor( () => expect( error.hidden ).toBe( false ) );

		expect( tiles().map( ( tile ) => tile.dataset.name ) ).toEqual( [
			'a.zip',
		] );
		expect(
			tiles()[ 0 ].querySelector( '.field-kit__attachment-details' )
				.textContent
		).toBe( '5 B · This server' );

		// The third never left the browser.
		expect( sent ).toHaveLength( 2 );
		expect( sent[ 0 ].get( 'action' ) ).toBe( 'upload-attachment' );
		expect( sent[ 0 ].get( 'private' ) ).toBe( '1' );
		expect( sent[ 0 ].get( 'async-upload' ).name ).toBe( 'a.zip' );
		expect( error.textContent ).toBe(
			'b.exe could not be uploaded. Not that kind. c.zip is too large.'
		);
		expect(
			document.querySelector( '.field-kit__attachments-progress' ).hidden
		).toBe( true );
	} );

	test( 'somebody who may not upload is not offered it', () => {
		draw( [] );

		expect(
			document.querySelector( '.field-kit__attachments-drop' ).hidden
		).toBe( true );
		expect(
			drop( [ new File( [ 'hello' ], 'a.zip' ) ] ).defaultPrevented
		).toBe( false );
	} );
} );

describe( 'checkboxes under a file, and a file on two lists', () => {
	const SHARED = { ...RULES, shared: true };

	/**
	 * A row's checkboxes, as AttachmentsType draws them: one for PDFs, one
	 * for any file.
	 *
	 * @param {number}  index   The row.
	 * @param {string}  kind    The file's kind; '' for the blank.
	 * @param {boolean} stamped Whether the PDF's box is ticked.
	 * @return {string} Markup.
	 */
	const boxes = ( index, kind, stamped = false ) =>
		[
			[ 'my_stamp', 'pdf', 'pdf' === kind, stamped ],
			[ 'my_any', '', '' !== kind, false ],
		]
			.map(
				( [ key, kinds, offered, on ] ) =>
					`<label class="field-kit__attachment-checkbox" data-checkbox="${ key }" data-kinds="${ kinds }"${ offered ? '' : ' hidden' }>` +
					`<input type="hidden" name="files[${ index }][${ key }]" value="0"${ offered ? '' : ' disabled' } />` +
					`<input type="checkbox" class="field-kit__attachment-checkbox-input" name="files[${ index }][${ key }]" value="1"${ on ? ' checked' : '' }${ offered ? '' : ' disabled' } /> <span>${ key }</span></label>`
			)
			.join( '' );

	/**
	 * A row's box, by key.
	 *
	 * @param {Element} one The row.
	 * @param {string}  key The box.
	 * @return {Element} Its label.
	 */
	const box = ( one, key ) =>
		one.querySelector( `[data-checkbox="${ key }"]` );

	/**
	 * Choose a file in one list of several.
	 *
	 * @param {Element} wrap The list.
	 * @param {string}  path The address.
	 */
	const chooseIn = ( wrap, path ) => {
		const input = wrap.querySelector(
			'.field-kit__attachments-picker .field-kit__media-value'
		);

		input.value = path;
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	};

	test( 'a box is offered only under a file of its kind', () => {
		document.body.innerHTML = list( [], RULES, boxes( -1, '' ) );
		modules.init( document );

		const wrap = document.querySelector( '.field-kit__attachments' );

		chooseIn( wrap, 's3://packs/manual.pdf' );
		chooseIn( wrap, 's3://packs/kit.zip' );

		const [ pdf, zip ] = wrap.querySelectorAll(
			'.field-kit__repeater-rows > li'
		);

		expect( box( pdf, 'my_stamp' ).hidden ).toBe( false );
		expect(
			box( pdf, 'my_stamp' ).querySelector( 'input[type="checkbox"]' )
				.disabled
		).toBe( false );
		expect( box( zip, 'my_stamp' ).hidden ).toBe( true );
		expect(
			Array.from(
				box( zip, 'my_stamp' ).querySelectorAll( 'input' )
			).every( ( input ) => input.disabled )
		).toBe( true );

		// One naming no kind is under both, and each starts unticked.
		expect( box( zip, 'my_any' ).hidden ).toBe( false );
		expect(
			box( pdf, 'my_stamp' ).querySelector( 'input[type="checkbox"]' )
				.checked
		).toBe( false );
	} );

	test( 'a shared file says the same name and boxes on every list', () => {
		const path = 's3://packs/manual.pdf';
		const one = [ path, 'manual.pdf', 'pdf', 'storage', boxes( 0, 'pdf' ) ];

		document.body.innerHTML =
			'<form>' +
			list( [ one ], SHARED ) +
			list( [ one ], SHARED ) +
			'</form>';
		modules.init( document );

		const [ first, second ] = document.querySelectorAll(
			'.field-kit__repeater-rows > li'
		);
		const heard = vi.fn();

		second.addEventListener( 'change', heard );

		const name = first.querySelector( '.field-kit__attachment-label' );

		name.value = 'The guide';
		name.dispatchEvent( new Event( 'input', { bubbles: true } ) );

		const tick = box( first, 'my_stamp' ).querySelector(
			'input[type="checkbox"]'
		);

		tick.checked = true;
		tick.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		expect(
			second.querySelector( '.field-kit__attachment-label' ).value
		).toBe( 'The guide' );
		expect(
			second.querySelector( '.field-kit__attachment-name-start' )
				.textContent
		).toBe( 'The guide' );
		expect(
			box( second, 'my_stamp' ).querySelector( 'input[type="checkbox"]' )
				.checked
		).toBe( true );

		// Said there too, so whatever watches that list hears it.
		expect( heard ).toHaveBeenCalled();
	} );

	test( 'a file put in a row says what another list says of it', () => {
		const path = 's3://packs/manual.pdf';

		document.body.innerHTML =
			'<form>' +
			list(
				[
					[
						path,
						'manual.pdf',
						'pdf',
						'storage',
						boxes( 0, 'pdf', true ),
					],
				],
				SHARED
			) +
			list( [], SHARED, boxes( -1, '' ) ) +
			'</form>';
		modules.init( document );
		document.querySelector( '.field-kit__attachment-label' ).value =
			'The guide';

		const second = document.querySelectorAll(
			'.field-kit__attachments'
		)[ 1 ];

		chooseIn( second, path );

		const added = second.querySelector( '.field-kit__repeater-rows > li' );

		expect(
			added.querySelector( '.field-kit__attachment-label' ).value
		).toBe( 'The guide' );
		expect(
			box( added, 'my_stamp' ).querySelector( 'input[type="checkbox"]' )
				.checked
		).toBe( true );
	} );

	test( 'lists that do not share keep their own', () => {
		const path = 's3://packs/manual.pdf';
		const one = [ path, 'manual.pdf', 'pdf', 'storage', boxes( 0, 'pdf' ) ];

		document.body.innerHTML =
			'<form>' + list( [ one ] ) + list( [ one ] ) + '</form>';
		modules.init( document );

		const [ first, second ] = document.querySelectorAll(
			'.field-kit__repeater-rows > li'
		);
		const name = first.querySelector( '.field-kit__attachment-label' );

		name.value = 'The guide';
		name.dispatchEvent( new Event( 'input', { bubbles: true } ) );

		expect(
			second.querySelector( '.field-kit__attachment-label' ).value
		).toBe( '' );
	} );
} );
