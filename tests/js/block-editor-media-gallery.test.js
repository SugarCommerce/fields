/**
 * Audio and video in the block editor's sidebar (block-editor/
 * media-gallery.js): drawn for real, against stand-ins for the editor's
 * media library, its buttons and windows.
 */
import { createElement, createRoot, useState } from '@wordpress/element';
import { act } from 'react';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';

const editor = vi.hoisted( () => ( {
	frames: {},
	opened: [],
	asked: [],
	said: [],
	sounds: [],
} ) );

vi.mock( '@wordpress/a11y', () => ( {
	speak: ( words ) => editor.said.push( words ),
} ) );
vi.mock( '@wordpress/icons', () => ( {
	audio: 'audio',
	closeSmall: 'x',
	play: 'play',
	video: 'video',
} ) );
vi.mock( '@wordpress/compose', () => ( { useInstanceId: () => 'help-1' } ) );
vi.mock( '@wordpress/block-editor', () => ( {
	MediaUploadCheck: ( { children } ) => children,
	MediaUpload: ( props ) => {
		const name = props.multiple ? 'add' : props.value;

		editor.frames[ name ] = props;

		return props.render( { open: () => editor.opened.push( name ) } );
	},
} ) );
vi.mock( '@wordpress/components', async () => {
	const { createElement: el } = await import( '@wordpress/element' );

	return {
		Button: ( { label, icon, showTooltip, children, ...props } ) => {
			const { onClick, onKeyDown, className, type, disabled } = props;

			return el(
				'button',
				{
					type: type || 'button',
					'aria-label': props[ 'aria-label' ] || label,
					'data-tooltip': false === showTooltip ? undefined : label,
					className,
					disabled,
					onClick,
					onKeyDown,
				},
				children
			);
		},
		Icon: ( { icon } ) => el( 'i', { 'data-icon': icon } ),
		Modal: ( { title, children, onRequestClose } ) =>
			el(
				'div',
				{ role: 'dialog', 'aria-label': title },
				children,
				el( 'button', { id: 'close', onClick: onRequestClose } )
			),
	};
} );

const { MediaGallery, coverOf, typeOf, withMore } =
	await import( '../../assets/js/block-editor/media-gallery.js' );

// React's act() waits until what something changed is drawn, however slow
// the machine.
globalThis.IS_REACT_ACT_ENVIRONMENT = true;

/** What the media library has, as it hands a file over. */
const FILES = {
	1: {
		id: 1,
		title: 'Kick &amp; snare',
		filename: 'kick.wav',
		url: '/kick.wav',
		icon: '/audio.svg',
		thumb: { src: '/audio.svg' },
	},
	2: {
		id: 2,
		title: 'Full demo',
		filename: 'demo.mp3',
		url: '/demo.mp3',
		icon: '/audio.svg',
		thumb: { src: '/cover.jpg' },
	},
	3: {
		id: 3,
		title: 'Walkthrough',
		filename: 'walk.mp4',
		url: '/walk.mp4',
		icon: '/video.svg',
		thumb: { src: '/video.svg' },
	},
	// Links, as sugarcommerce/media-links has the library hand them over.
	4: {
		id: 4,
		title: 'Beats &amp; bass',
		filename: 'Beats & bass',
		url: 'https://www.youtube.com/watch?v=1',
		icon: '/video.svg',
		thumb: { src: '/still.jpg' },
		mediaLink: { site: 'YouTube', player: '<p id="it"></p>' },
	},
	5: {
		id: 5,
		title: 'Demo track',
		filename: 'Demo track',
		url: 'https://soundcloud.com/a/b.mp3',
		icon: '/audio.svg',
		thumb: { src: '/audio.svg' },
		mediaLink: { site: 'SoundCloud', player: '<p id="it"></p>' },
	},
	// With what it is, as the library says of every file.
	6: {
		id: 6,
		type: 'image',
		title: 'Cover',
		filename: 'cover.jpg',
		url: '/cover-full.jpg',
		icon: '/image.svg',
		sizes: { medium: { url: '/cover-small.jpg' } },
	},
	7: {
		id: 7,
		type: 'video',
		title: 'Teaser',
		filename: 'teaser.mp4',
		url: '/teaser.mp4',
		icon: '/video.svg',
		thumb: { src: '/video.svg' },
	},
};

let root;
let given;

/**
 * Draw the gallery, holding what it changes as the editor does.
 *
 * @param {Object[]} value The items.
 * @param {Object}   props Anything else it is given.
 */
async function draw( value, props = {} ) {
	given = [];

	const Holder = () => {
		const [ items, setItems ] = useState( value );

		return createElement( MediaGallery, {
			kind: 'audio',
			...props,
			value: items,
			onChange: ( next ) => {
				given.push( next );
				setItems( next );
			},
		} );
	};

	document.body.innerHTML = '<div id="here"></div>';
	root = createRoot( document.getElementById( 'here' ) );
	await act( async () => root.render( createElement( Holder ) ) );
}

/**
 * A button, or a box, by what it is called.
 *
 * @param {string} label Its name.
 * @return {Element|null} It.
 */
const named = ( label ) =>
	document.querySelector( `[aria-label="${ label }"]` ) ||
	[ ...document.querySelectorAll( 'button' ) ].find(
		( button ) => button.textContent === label
	) ||
	null;

/**
 * Press one.
 *
 * @param {string} label Its name.
 */
const press = ( label ) => act( async () => named( label ).click() );

beforeEach( () => {
	Object.assign( editor, {
		frames: {},
		opened: [],
		asked: [],
		said: [],
		sounds: [],
	} );

	window.wp = {
		media: {
			query: ( { post__in: ids } ) => {
				editor.asked.push( ids );

				return {
					more: () => ( { done: ( then ) => then() } ),
					toJSON: () => ids.map( ( id ) => FILES[ id ] ),
				};
			},
			attachment: ( id ) => ( { toJSON: () => FILES[ id ] } ),
		},
	};

	window.Audio = class extends EventTarget {
		constructor( url ) {
			super();
			this.url = url;
			this.on = false;
			editor.sounds.push( this );
		}
		play() {
			this.on = true;

			return Promise.resolve();
		}
		pause() {
			this.on = false;
		}
	};
} );

afterEach( () => act( async () => root?.unmount() ) );

test( 'a file is shown by its cover, or an icon and what it is', async () => {
	await draw( [
		{ id: 1, title: '', link: false },
		{ id: 2, title: '', link: false },
	] );

	const [ first, second ] = document.querySelectorAll(
		'.sugarcommerce-gallery__item'
	);

	expect( first.querySelector( '[data-icon=audio]' ) ).toBeTruthy();
	expect( first.textContent ).toContain( 'WAV' );
	expect( first.textContent ).toContain( 'Kick & snare' );
	expect( second.querySelector( 'img' ).src ).toContain( '/cover.jpg' );
	expect( editor.asked ).toEqual( [ [ 1, 2 ] ] );
} );

test( 'what plays it takes the icon’s place, where there is one', async () => {
	await draw( [
		{ id: 1, title: '', link: false },
		{ id: 2, title: '', link: false },
	] );

	const [ icon, cover ] = document.querySelectorAll(
		'.sugarcommerce-gallery__play'
	);
	const mark = document.querySelector( '.sugarcommerce-gallery__type' );

	expect( icon.classList.contains( 'has-type' ) ).toBe( true );
	expect( cover.classList.contains( 'has-type' ) ).toBe( false );
	expect( mark.className ).toContain( 'has-play' );
	expect( mark.className ).not.toContain( 'is-playing' );

	await press( 'Play Kick & snare' );
	expect( mark.className ).toContain( 'is-playing' );
} );

test( 'a title of its own is shown before the file’s', async () => {
	await draw( [ { id: 1, title: 'The kick', link: false } ] );

	expect( named( 'The kick, 1 of 1' ) ).toBeTruthy();
} );

test( 'a video without a picture shows a moment of itself', async () => {
	await draw( [ { id: 3, title: '', link: false } ], { kind: 'video' } );

	expect( document.querySelector( 'video' ).src ).toContain(
		'/walk.mp4#t=0.5'
	);
} );

test( 'audio plays one at a time, until stopped or over', async () => {
	await draw( [
		{ id: 1, title: '', link: false },
		{ id: 2, title: '', link: false },
	] );

	await press( 'Play Kick & snare' );
	expect( editor.sounds.map( ( { url, on } ) => [ url, on ] ) ).toEqual( [
		[ '/kick.wav', true ],
	] );
	expect( named( 'Stop Kick & snare' ) ).toBeTruthy();

	await press( 'Play Full demo' );
	expect( editor.sounds.map( ( { on } ) => on ) ).toEqual( [ false, true ] );
	expect( named( 'Play Kick & snare' ) ).toBeTruthy();

	await press( 'Stop Full demo' );
	expect( editor.sounds[ 1 ].on ).toBe( false );

	await press( 'Play Full demo' );
	await act( async () =>
		editor.sounds[ 2 ].dispatchEvent( new Event( 'ended' ) )
	);
	expect( named( 'Play Full demo' ) ).toBeTruthy();
} );

test( 'one taken out, or left, is not heard any more', async () => {
	await draw( [
		{ id: 1, title: '', link: false },
		{ id: 2, title: '', link: false },
	] );

	await press( 'Play Kick & snare' );
	await press( 'Remove Kick & snare' );
	expect( editor.sounds[ 0 ].on ).toBe( false );
	expect( given.at( -1 ) ).toEqual( [ { id: 2, title: '', link: false } ] );
	expect( editor.said.at( -1 ) ).toBe( 'Kick & snare removed' );

	await press( 'Play Full demo' );
	root.unmount();
	root = null;
	expect( editor.sounds[ 1 ].on ).toBe( false );
} );

test( 'files chosen go at the end, each once, and are told of', async () => {
	const told = [];

	await draw( [ { id: 1, title: 'The kick', link: false } ], {
		onFile: ( file ) => told.push( file.id ),
	} );
	await act( async () =>
		editor.frames.add.onSelect( [ FILES[ 1 ], FILES[ 2 ] ] )
	);

	expect( editor.frames.add.allowedTypes ).toEqual( [ 'audio' ] );
	expect( given.at( -1 ) ).toEqual( [
		{ id: 1, title: 'The kick', link: false },
		{ id: 2, title: '', link: false },
	] );
	expect( told ).toEqual( [ 1, 2 ] );
} );

test( 'a tile opens the library on its file: renamed there, or another chosen', async () => {
	await draw( [ { id: 1, title: '', link: false } ] );
	await press( 'Kick & snare, 1 of 1' );
	expect( editor.opened ).toEqual( [ 1 ] );

	const kept = FILES[ 1 ];

	FILES[ 1 ] = { ...kept, title: 'Kick 2' };
	await act( async () => editor.frames[ 1 ].onClose() );
	expect( named( 'Kick 2, 1 of 1' ) ).toBeTruthy();
	expect( given ).toEqual( [] );
	FILES[ 1 ] = kept;

	await act( async () => editor.frames[ 1 ].onSelect( FILES[ 2 ] ) );
	expect( given.at( -1 ) ).toEqual( [ { id: 2, title: '', link: false } ] );
} );

test( 'the arrow keys move one, and say where it is', async () => {
	await draw( [
		{ id: 1, title: '', link: false },
		{ id: 2, title: '', link: false },
	] );
	await act( async () =>
		named( 'Full demo, 2 of 2' ).dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft', bubbles: true } )
		)
	);

	expect( given.at( -1 ).map( ( { id } ) => id ) ).toEqual( [ 2, 1 ] );
	expect( editor.said.at( -1 ) ).toBe( 'Full demo moved to 1 of 2' );
} );

test( 'a link is chosen, named and pictured as a file is, and played in a window', async () => {
	await draw( [], { kind: 'video' } );
	await act( async () => editor.frames.add.onSelect( [ FILES[ 4 ] ] ) );

	expect( given ).toEqual( [ [ { id: 4, title: '', link: true } ] ] );
	expect( document.querySelector( 'img' ).src ).toContain( '/still.jpg' );

	await press( 'Play Beats & bass' );
	expect( document.querySelector( '[role=dialog] #it' ) ).toBeTruthy();
	expect( document.querySelector( '[role=dialog] video' ) ).toBeNull();
	await act( async () => document.getElementById( 'close' ).click() );
	expect( document.querySelector( '[role=dialog]' ) ).toBeNull();
} );

test( 'a link without a picture says its site, and is no file to play', async () => {
	await draw( [ { id: 5, title: '', link: true } ] );

	expect(
		document.querySelector( '.sugarcommerce-gallery__type' ).textContent
	).toBe( 'SoundCloud' );

	await press( 'Play Demo track' );
	expect( editor.sounds ).toEqual( [] );
	expect( document.querySelector( '[role=dialog] #it' ) ).toBeTruthy();
} );

test( 'a video file plays in a window', async () => {
	await draw( [ { id: 3, title: '', link: false } ], { kind: 'video' } );
	await press( 'Play Walkthrough' );

	expect( document.querySelector( '[role=dialog] video' ).src ).toContain(
		'/walk.mp4'
	);
} );

test( 'pictures and videos share a grid, where only a video plays', async () => {
	await draw(
		[
			{ id: 6, title: '', link: false },
			{ id: 7, title: '', link: false },
		],
		{ kind: [ 'image', 'video' ] }
	);

	const [ image, video ] = document.querySelectorAll(
		'.sugarcommerce-gallery__item'
	);

	expect( image.querySelector( 'img' ).src ).toContain( '/cover-small.jpg' );
	expect( video.querySelector( 'video' ).src ).toContain( '/teaser.mp4' );
	expect( named( 'Play Cover' ) ).toBeNull();
	expect(
		document.querySelector( '.sugarcommerce-gallery__title' )
	).toBeNull();

	await press( 'Play Teaser' );
	expect( document.querySelector( '[role=dialog] video' ) ).toBeTruthy();

	expect( editor.frames.add.allowedTypes ).toEqual( [ 'image', 'video' ] );
	expect( editor.frames.add.modalClass ).toBe( 'takes-media-links' );
	expect( editor.frames[ 6 ].modalClass ).toBe( 'takes-media-links' );
} );

test( 'one in a shared grid is blank until it is known what it is', async () => {
	window.wp.media.query = () => ( { more: () => ( { done: () => {} } ) } );
	await draw( [ { id: 6, title: '', link: false } ], {
		kind: [ 'image', 'video' ],
	} );

	expect( named( 'Item 1, 1 of 1' ).innerHTML ).toBe( '' );
} );

test( 'the media library is the one way in', async () => {
	await draw( [] );

	expect( document.querySelectorAll( 'button' ) ).toHaveLength( 1 );
	expect( named( 'Add files' ) ).toBeTruthy();
} );

test( 'what is known of a file', () => {
	expect( coverOf( FILES[ 1 ] ) ).toBe( '' );
	expect( coverOf( FILES[ 2 ] ) ).toBe( '/cover.jpg' );
	expect( coverOf( undefined ) ).toBe( '' );
	expect( typeOf( { url: '/a/b.ogg?x=1.zip' } ) ).toBe( 'OGG' );
	expect( typeOf( { filename: 'none' } ) ).toBe( '' );
	expect( typeOf( FILES[ 5 ] ) ).toBe( 'SoundCloud' );
	expect(
		withMore( [ { id: 1 } ], [ { id: 1 }, { id: 2 }, { id: '2' } ] )
	).toEqual( [ { id: 1 }, { id: 2 } ] );
} );
