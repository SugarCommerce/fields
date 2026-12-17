/**
 * The gallery for the block editor's sidebar (block-editor/gallery.js):
 * drawn for real, against stand-ins for the editor's media library, its
 * buttons and its store of pictures.
 */
import { createElement, createRoot, useState } from '@wordpress/element';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';

const editor = vi.hoisted( () => ( {
	frames: [],
	opened: [],
	pictures: null,
	asked: [],
	said: [],
} ) );

vi.mock( '@wordpress/a11y', () => ( {
	speak: ( words ) => editor.said.push( words ),
} ) );
vi.mock( '@wordpress/icons', () => ( { closeSmall: 'x' } ) );
vi.mock( '@wordpress/compose', () => ( { useInstanceId: () => 'help-1' } ) );
vi.mock( '@wordpress/data', () => ( {
	useSelect: ( read ) =>
		read( () => ( {
			getEntityRecords: ( kind, name, query ) => {
				editor.asked.push( query.include );

				return editor.pictures;
			},
		} ) ),
} ) );
vi.mock( '@wordpress/block-editor', () => ( {
	MediaUploadCheck: ( { children } ) => children,
	MediaUpload: ( props ) => {
		editor.frames[ props.gallery ? 'edit' : 'add' ] = props;

		return props.render( {
			open: () => editor.opened.push( props.gallery ? 'edit' : 'add' ),
		} );
	},
} ) );
vi.mock( '@wordpress/components', () => ( {
	Button: ( { label, icon, size, showTooltip, variant, ...props } ) => {
		const {
			__next40pxDefaultSize: tall,
			tooltipPosition,
			children,
			...rest
		} = props;

		return createElement(
			'button',
			{
				type: 'button',
				'aria-label': label,
				'data-tooltip': showTooltip ? label : undefined,
				...rest,
			},
			children
		);
	},
} ) );

const { ImageGallery, joined, thumbnail, titleOf, worded } =
	await import( '../../assets/js/block-editor/gallery.js' );

/**
 * Do something, and wait until what it changed is drawn.
 *
 * @param {Function} what What to do.
 */
async function act( what ) {
	await what();
	await new Promise( ( done ) => setTimeout( done, 20 ) );
}

/**
 * A picture, as the REST API gives it.
 *
 * @param {number} id Which.
 * @return {Object} It.
 */
const picture = ( id ) => ( {
	id,
	title: { rendered: `Kit &amp; loops ${ id }` },
	source_url: `full-${ id }.jpg`,
	media_details: { sizes: { medium: { source_url: `${ id }.jpg` } } },
} );

let root;
let given;

/**
 * Draw the gallery, holding what it changes as the editor does.
 *
 * @param {number[]} value The pictures.
 */
async function draw( value ) {
	given = [];

	const Holder = () => {
		const [ ids, setIds ] = useState( value );

		return createElement( ImageGallery, {
			value: ids,
			onChange: ( next ) => {
				given.push( next );
				setIds( next );
			},
		} );
	};

	document.body.innerHTML = '<div id="here"></div>';
	root = createRoot( document.getElementById( 'here' ) );
	await act( async () => root.render( createElement( Holder ) ) );
}

/**
 *
 */
const images = () => [
	...document.querySelectorAll( '.sugarcommerce-gallery__image' ),
];
/**
 *
 */
const shown = () =>
	images().map( ( image ) =>
		image.querySelector( 'img' )?.src.split( '/' ).pop()
	);

/**
 * Press a key on a picture.
 *
 * @param {number} at  Which picture.
 * @param {string} key The key.
 */
const press = ( at, key ) =>
	act( async () =>
		images()[ at ].dispatchEvent(
			new window.KeyboardEvent( 'keydown', { key, bubbles: true } )
		)
	);

/**
 * One step of dragging a picture.
 *
 * @param {number} at   Over which picture.
 * @param {string} type The event.
 * @return {Event} It.
 */
async function dragged( at, type ) {
	const event = new window.Event( type, { bubbles: true, cancelable: true } );

	event.dataTransfer = { setData: () => {} };

	await act( async () => {
		images()[ at ].closest( 'li' ).dispatchEvent( event );
		await new Promise( ( done ) => setTimeout( done ) );
	} );

	return event;
}

beforeEach( () => {
	editor.pictures = [ 3, 5, 8 ].map( picture );
	editor.opened = [];
	editor.asked = [];
	editor.said = [];
} );

afterEach( () => act( async () => root?.unmount() ) );

test( 'the pictures are drawn small, in their order, whatever order they are read in', async () => {
	await draw( [ 8, 3, 5 ] );

	expect( shown() ).toEqual( [ '8.jpg', '3.jpg', '5.jpg' ] );
	expect( images()[ 1 ].getAttribute( 'aria-label' ) ).toBe( 'Image 2 of 3' );
	expect( images()[ 1 ].dataset.tooltip ).toBe( 'Edit Kit & loops 3' );
} );

test( 'those chosen are added at the end, each once', async () => {
	await draw( [ 3 ] );
	await act( async () =>
		editor.frames.add.onSelect( [
			{ id: 9, url: 'nine.jpg' },
			{ id: 3, url: 'three.jpg' },
		] )
	);

	expect( given ).toEqual( [ [ 3, 9 ] ] );

	// Drawn from what the library handed over: the store has not got it.
	expect( shown()[ 1 ] ).toBe( 'nine.jpg' );
} );

test( 'a picture is pressed to open the gallery window, which answers with the whole list', async () => {
	await draw( [ 3, 5 ] );
	await act( async () => images()[ 0 ].click() );
	expect( editor.opened ).toEqual( [ 'edit' ] );
	expect( editor.frames.edit.value ).toEqual( [ 3, 5 ] );

	await act( async () =>
		editor.frames.edit.onSelect( [ { id: 5 }, { id: 8 } ] )
	);
	expect( given ).toEqual( [ [ 5, 8 ] ] );
} );

test( 'the cross takes one out', async () => {
	await draw( [ 3, 5, 8 ] );
	await act( async () =>
		document
			.querySelectorAll( '.sugarcommerce-gallery__remove' )[ 1 ]
			.click()
	);

	expect( given ).toEqual( [ [ 3, 8 ] ] );
	expect( editor.said ).toEqual( [ 'Image removed' ] );
} );

test( 'from the keyboard: the arrows move one, keeping the focus, and Delete takes it out', async () => {
	await draw( [ 3, 5, 8 ] );
	images()[ 0 ].focus();
	await press( 0, 'ArrowRight' );

	expect( given ).toEqual( [ [ 5, 3, 8 ] ] );
	expect( document.activeElement ).toBe( images()[ 1 ] );
	expect( editor.said ).toEqual( [ 'Image moved to 2 of 3' ] );

	// The last goes no further.
	await press( 2, 'ArrowRight' );
	expect( given ).toHaveLength( 1 );

	await press( 2, 'Delete' );
	expect( given[ 1 ] ).toEqual( [ 5, 3 ] );
	expect( document.activeElement ).toBe( images()[ 1 ] );
} );

test( 'dragged, the others make way, and it changes where it is dropped', async () => {
	await draw( [ 3, 5, 8 ] );
	await dragged( 0, 'dragstart' );
	await dragged( 2, 'dragenter' );

	expect( shown() ).toEqual( [ '5.jpg', '8.jpg', '3.jpg' ] );
	expect( given ).toEqual( [] );

	await dragged( 2, 'drop' );
	expect( given ).toEqual( [ [ 5, 8, 3 ] ] );
} );

test( 'a drag given up leaves the order as it was', async () => {
	await draw( [ 3, 5, 8 ] );
	await dragged( 0, 'dragstart' );
	await dragged( 2, 'dragenter' );
	await dragged( 2, 'dragend' );

	expect( shown() ).toEqual( [ '3.jpg', '5.jpg', '8.jpg' ] );
	expect( given ).toEqual( [] );
} );

test( 'somebody else’s drag over it is not taken', async () => {
	await draw( [ 3, 5 ] );

	expect( ( await dragged( 1, 'dragover' ) ).defaultPrevented ).toBe( false );
	expect( ( await dragged( 1, 'drop' ) ).defaultPrevented ).toBe( false );
	expect( given ).toEqual( [] );
} );

test( 'the pictures stay while a changed list is asked for', async () => {
	await draw( [ 3, 5 ] );
	editor.pictures = null;
	await press( 0, 'ArrowRight' );

	expect( shown() ).toEqual( [ '5.jpg', '3.jpg' ] );
} );

test( 'with none there is the one button, and nothing is asked for', async () => {
	await draw( [] );

	expect( images() ).toHaveLength( 0 );
	expect( editor.asked ).toEqual( [] );
	expect( document.querySelectorAll( 'button' ) ).toHaveLength( 1 );
} );

test( 'what it works out', () => {
	expect( joined( [ 3 ], [ '3', 0, 4 ] ) ).toEqual( [ 3, 4 ] );
	expect( worded( '{number} of {total}', { number: 1, total: 2 } ) ).toBe(
		'1 of 2'
	);
	expect( thumbnail( { url: 'full.jpg' } ) ).toBe( 'full.jpg' );
	expect(
		thumbnail( { url: 'full.jpg', sizes: { thumbnail: { url: 's.jpg' } } } )
	).toBe( 's.jpg' );
	expect( thumbnail( undefined ) ).toBe( '' );
	expect( titleOf( { title: 'From the library' } ) ).toBe(
		'From the library'
	);
	expect( titleOf( undefined ) ).toBe( '' );
} );
