/**
 * Audio and video in the block editor's sidebar (block-editor/
 * media-gallery.js): drawn for real, against stand-ins for the editor's
 * media library, its buttons and windows, and the sites links are to.
 */
import { createElement, createRoot, useState } from '@wordpress/element';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';

const editor = vi.hoisted( () => ( {
	frames: {},
	opened: [],
	asked: [],
	paths: [],
	answers: {},
	sites: {},
	said: [],
	sounds: [],
} ) );

vi.mock( '@wordpress/a11y', () => ( {
	speak: ( words ) => editor.said.push( words ),
} ) );
vi.mock( '@wordpress/icons', () => ( {
	audio: 'audio',
	closeSmall: 'x',
	link: 'link',
	play: 'play',
	video: 'video',
} ) );
vi.mock( '@wordpress/url', () => ( {
	addQueryArgs: ( path, { url } ) => `${ path }?${ url }`,
} ) );
vi.mock( '@wordpress/api-fetch', () => ( {
	default: async ( { path } ) => {
		const link = path.split( '?' ).slice( 1 ).join( '?' );

		editor.paths.push( path );

		if ( ! editor.answers[ link ] ) {
			throw new Error( 'Paste a link to YouTube.' );
		}

		return editor.answers[ link ];
	},
} ) );
vi.mock( '@wordpress/compose', () => ( { useInstanceId: () => 'help-1' } ) );
vi.mock( '@wordpress/data', () => ( {
	useSelect: ( read ) =>
		read( () => ( { getEmbedPreview: ( url ) => editor.sites[ url ] } ) ),
	resolveSelect: () => ( {
		getEmbedPreview: async ( url ) => editor.sites[ url ],
	} ),
} ) );
vi.mock( '@wordpress/block-editor', () => ( {
	MediaUploadCheck: ( { children } ) => children,
	MediaUpload: ( props ) => {
		const name = props.multiple ? 'add' : props.value;

		editor.frames[ name ] = props;

		return props.render( { open: () => editor.opened.push( name ) } );
	},
} ) );
vi.mock( '@wordpress/components', async () => {
	const { createElement: el, useState: state } =
		await import( '@wordpress/element' );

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
		Dropdown: ( { renderToggle, renderContent } ) => {
			const [ isOpen, setOpen ] = state( false );

			return el(
				'div',
				null,
				renderToggle( {
					isOpen,
					onToggle: () => setOpen( ! isOpen ),
				} ),
				isOpen && renderContent( { onClose: () => setOpen( false ) } )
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
		TextControl: ( { label, value, onChange } ) =>
			el( 'input', {
				'aria-label': label,
				value,
				onChange: ( event ) => onChange( event.target.value ),
			} ),
	};
} );

const { MediaGallery, coverOf, siteOf, typeOf, withMore } =
	await import( '../../assets/js/block-editor/media-gallery.js' );

/**
 * Do something, and wait until what it changed is drawn.
 *
 * @param {Function} what What to do.
 */
async function act( what ) {
	await what();
	await new Promise( ( done ) => setTimeout( done, 25 ) );
}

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
			embed: '/embed',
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

/**
 * Type in a box.
 *
 * @param {string} label The box.
 * @param {string} text  What.
 */
const type = ( label, text ) =>
	act( async () => {
		const box = named( label );

		Object.getOwnPropertyDescriptor(
			window.HTMLInputElement.prototype,
			'value'
		).set.call( box, text );
		box.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	} );

beforeEach( () => {
	Object.assign( editor, {
		frames: {},
		opened: [],
		asked: [],
		paths: [],
		answers: {},
		sites: {},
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

afterEach( () => root?.unmount() );

test( 'a file is shown by its cover, or an icon and what it is', async () => {
	await draw( [
		{ id: 1, url: '', title: '' },
		{ id: 2, url: '', title: '' },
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
		{ id: 1, url: '', title: '' },
		{ id: 2, url: '', title: '' },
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
	await draw( [ { id: 1, url: '', title: 'The kick' } ] );

	expect( named( 'The kick, 1 of 1' ) ).toBeTruthy();
} );

test( 'a video without a picture shows a moment of itself', async () => {
	await draw( [ { id: 3, url: '', title: '' } ], { kind: 'video' } );

	expect( document.querySelector( 'video' ).src ).toContain(
		'/walk.mp4#t=0.5'
	);
} );

test( 'audio plays one at a time, until stopped or over', async () => {
	await draw( [
		{ id: 1, url: '', title: '' },
		{ id: 2, url: '', title: '' },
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
		{ id: 1, url: '', title: '' },
		{ id: 2, url: '', title: '' },
	] );

	await press( 'Play Kick & snare' );
	await press( 'Remove Kick & snare' );
	expect( editor.sounds[ 0 ].on ).toBe( false );
	expect( given.at( -1 ) ).toEqual( [ { id: 2, url: '', title: '' } ] );
	expect( editor.said.at( -1 ) ).toBe( 'Kick & snare removed' );

	await press( 'Play Full demo' );
	root.unmount();
	root = null;
	expect( editor.sounds[ 1 ].on ).toBe( false );
} );

test( 'files chosen go at the end, each once, and are told of', async () => {
	const told = [];

	await draw( [ { id: 1, url: '', title: 'The kick' } ], {
		onFile: ( file ) => told.push( file.id ),
	} );
	await act( async () =>
		editor.frames.add.onSelect( [ FILES[ 1 ], FILES[ 2 ] ] )
	);

	expect( editor.frames.add.allowedTypes ).toEqual( [ 'audio' ] );
	expect( given.at( -1 ) ).toEqual( [
		{ id: 1, url: '', title: 'The kick' },
		{ id: 2, url: '', title: '' },
	] );
	expect( told ).toEqual( [ 1, 2 ] );
} );

test( 'a tile opens the library on its file: renamed there, or another chosen', async () => {
	await draw( [ { id: 1, url: '', title: '' } ] );
	await press( 'Kick & snare, 1 of 1' );
	expect( editor.opened ).toEqual( [ 1 ] );

	const kept = FILES[ 1 ];

	FILES[ 1 ] = { ...kept, title: 'Kick 2' };
	await act( async () => editor.frames[ 1 ].onClose() );
	expect( named( 'Kick 2, 1 of 1' ) ).toBeTruthy();
	expect( given ).toEqual( [] );
	FILES[ 1 ] = kept;

	await act( async () => editor.frames[ 1 ].onSelect( FILES[ 2 ] ) );
	expect( given.at( -1 ) ).toEqual( [ { id: 2, url: '', title: '' } ] );
} );

test( 'the arrow keys move one, and say where it is', async () => {
	await draw( [
		{ id: 1, url: '', title: '' },
		{ id: 2, url: '', title: '' },
	] );
	await act( async () =>
		named( 'Full demo, 2 of 2' ).dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft', bubbles: true } )
		)
	);

	expect( given.at( -1 ).map( ( { id } ) => id ) ).toEqual( [ 2, 1 ] );
	expect( editor.said.at( -1 ) ).toBe( 'Full demo moved to 1 of 2' );
} );

test( 'a link is checked, and named as its site names it', async () => {
	const url = 'https://www.youtube.com/watch?v=1';

	editor.answers[ 'https://youtu.be/1' ] = { url, html: '<p id="it"></p>' };
	editor.answers[ url ] = editor.answers[ 'https://youtu.be/1' ];
	editor.sites[ url ] = {
		title: 'Beats &amp; bass',
		thumbnail_url: '/still.jpg',
	};

	await draw( [], { kind: 'video' } );
	await press( 'Add from link' );
	await type( 'Link', 'https://youtu.be/1' );
	await press( 'Add' );

	expect( given ).toEqual( [ [ { id: 0, url, title: 'Beats & bass' } ] ] );
	expect( document.querySelector( 'img' ).src ).toContain( '/still.jpg' );

	// Played in a window, as its site plays it.
	await press( 'Play Beats & bass' );
	expect( document.querySelector( '[role=dialog] #it' ) ).toBeTruthy();
	await act( async () => document.getElementById( 'close' ).click() );
	expect( document.querySelector( '[role=dialog]' ) ).toBeNull();
} );

test( 'a link nothing plays is refused where it was typed', async () => {
	await draw( [] );
	await press( 'Add from link' );
	await type( 'Link', 'https://example.com' );
	await press( 'Add' );

	expect( document.querySelector( '[role=alert]' ).textContent ).toBe(
		'Paste a link to YouTube.'
	);
	expect( given ).toEqual( [] );
} );

test( 'the caller can make something of a link first', async () => {
	await draw( [], {
		onLink: async ( link ) =>
			link.endsWith( '.mp3' ) ? { id: 2, url: '', title: '' } : null,
	} );
	await press( 'Add from link' );
	await type( 'Link', 'https://example.com/demo.mp3' );
	await press( 'Add' );

	expect( given ).toEqual( [ [ { id: 2, url: '', title: '' } ] ] );
	expect( editor.paths ).toEqual( [] );
} );

test( 'a link’s title is typed on its tile', async () => {
	const url = 'https://soundcloud.com/a/b';

	editor.answers[ url ] = { url, html: '' };
	await draw( [ { id: 0, url, title: 'Old' } ] );
	await press( 'Old, 1 of 1' );
	await type( 'Title', 'New' );
	await press( 'Save' );

	expect( given ).toEqual( [ [ { id: 0, url, title: 'New' } ] ] );
} );

test( 'a link its site says nothing of is named by its site', async () => {
	await draw( [ { id: 0, url: 'https://www.soundcloud.com/a', title: '' } ] );

	expect(
		document.querySelector( '.sugarcommerce-gallery__type' ).textContent
	).toBe( 'soundcloud.com' );
	expect( named( 'Item 1, 1 of 1' ) ).toBeTruthy();
} );

test( 'links are not offered where none are taken', async () => {
	await draw( [], { embed: '' } );

	expect( named( 'Add from link' ) ).toBeNull();
} );

test( 'what is known of a file', () => {
	expect( coverOf( FILES[ 1 ] ) ).toBe( '' );
	expect( coverOf( FILES[ 2 ] ) ).toBe( '/cover.jpg' );
	expect( coverOf( undefined ) ).toBe( '' );
	expect( typeOf( { url: '/a/b.ogg?x=1.zip' } ) ).toBe( 'OGG' );
	expect( typeOf( { filename: 'none' } ) ).toBe( '' );
	expect( siteOf( 'https://open.spotify.com/track/1' ) ).toBe(
		'spotify.com'
	);
	expect( siteOf( 'nothing' ) ).toBe( '' );
	expect(
		withMore( [ { id: 1 } ], [ { id: 1 }, { url: 'a' }, { url: 'a' } ] )
	).toEqual( [ { id: 1 }, { url: 'a' } ] );
} );
