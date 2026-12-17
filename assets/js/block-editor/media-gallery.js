/**
 * Audio or video, or pictures and videos together, for the block editor's
 * sidebar, as tiles like the image gallery's (gallery.js), from the media
 * library.
 *
 * Source for a plugin's own build to import, as pickers.js is:
 *
 *     import { MediaGallery } from '…/sugarcommerce/fields/assets/js/block-editor/media-gallery';
 *
 *     <MediaGallery kind="audio" value={ items } onChange={ setItems } />
 *     <MediaGallery kind={ [ 'image', 'video' ] } value={ items } onChange={ setItems } />
 *
 * A tile shows the file's picture from the media library -- an audio file's
 * cover art, a video's first frame -- or an icon and what it is (MP3, WAV),
 * with its title under it. Under the pointer it has a play button: audio
 * plays where it is until stopped, one at a time, and a video opens in a
 * window. Pressing the tile opens the media library on the file, where its
 * title, caption and picture are changed. A grid with pictures in it has no
 * titles under its tiles, as the image gallery has none, and its videos'
 * play buttons are always there, to tell them from the pictures.
 *
 * With sugarcommerce/media-links the library holds links too, to YouTube,
 * SoundCloud and the rest, and hands one over with what it knows of it
 * (`mediaLink`). One is added, named and pictured there as a file is; here it
 * says its site where a file says what it is, and its player opens in the
 * window. A window for pictures and videos asks it for its box to paste a link
 * in, with the class `takes-media-links`.
 *
 * Each item is `{ id, title, link }`: the attachment, a title of its own when
 * it has one, and whether it is a link. Nothing is stored here. The words are
 * the caller's (`labels`), and the layout is gallery.css.
 */
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { Button, Icon, Modal } from '@wordpress/components';
import {
	createElement as h,
	RawHTML,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { audio, play as playIcon, video } from '@wordpress/icons';

import { thumbnail } from './gallery';
import { BASE, Tiles, worded } from './tiles';

/** Its words, unless the caller gives its own. */
export const MEDIA_LABELS = {
	add: 'Add files',
	addTitle: 'Add files',
	editTitle: 'Edit file',
	// `{title}`, `{number}` and `{total}`: which, and its place.
	item: '{title}, {number} of {total}',
	// `{number}`: one whose title is not known.
	unnamed: 'Item {number}',
	edit: 'Edit {title}',
	play: 'Play {title}',
	stop: 'Stop {title}',
	remove: 'Remove {title}',
	moved: '{title} moved to {number} of {total}',
	removed: '{title} removed',
	help: 'Press the arrow keys to move this, or Delete to remove it.',
};

/** Has sugarcommerce/media-links offer its box in a window for pictures too. */
const TAKES_LINKS = 'takes-media-links';

/** The icon of one without a picture. */
const ICONS = { audio, video };

/** What stops one playing, drawn as WordPress draws its play icon: it has none. */
const stopIcon = h(
	'svg',
	{ viewBox: '0 0 24 24' },
	h( 'path', { d: 'M7.5 7.5h9v9h-9z', fill: 'currentColor' } )
);

/**
 * A class, and those beside it that apply.
 *
 * @param {string}                  base The class.
 * @param {Object<string, boolean>} more Each other, and whether it applies.
 * @return {string} They.
 */
const classes = ( base, more ) =>
	[ base, ...Object.keys( more ).filter( ( name ) => more[ name ] ) ].join(
		' '
	);

/**
 * What tells one item from another.
 *
 * @param {Object} item The item.
 * @return {string} It.
 */
export const keyOf = ( item ) => String( Number( item.id ) );

/**
 * A list with more items at its end, each in it once.
 *
 * @param {Object[]} items The list.
 * @param {Object[]} more  What was chosen.
 * @return {Object[]} A new list.
 */
export function withMore( items, more ) {
	const list = [ ...items ];
	const there = new Set( items.map( keyOf ) );

	more.forEach( ( item ) => {
		if ( ! there.has( keyOf( item ) ) ) {
			there.add( keyOf( item ) );
			list.push( item );
		}
	} );

	return list;
}

/**
 * The picture a file has in the media library: an audio file's cover art, or
 * the one chosen for a video; a picture's own, small. WordPress gives its own
 * icon for one without.
 *
 * @param {Object} file The file, as the media library gives it.
 * @return {string} Its address, empty for none.
 */
export function coverOf( file ) {
	if ( 'image' === file?.type ) {
		return thumbnail( file );
	}

	const src = file?.thumb?.src || file?.image?.src || '';

	return src && src !== file.icon ? src : '';
}

/**
 * What it is, as people say it: MP3, WAV, MP4; a link, its site.
 *
 * @param {Object} file The file, as the media library gives it.
 * @return {string} It, empty when not known.
 */
export function typeOf( file ) {
	if ( file?.mediaLink ) {
		return file.mediaLink.site || '';
	}

	const name = String( file?.filename || file?.url || '' ).split( '?' )[ 0 ];
	const end = /\.([a-z0-9]{2,5})$/i.exec( name );

	return end ? end[ 1 ].toUpperCase() : '';
}

/**
 * What the media library knows of each file, asked for all at once and kept
 * once known.
 *
 * @param {number[]} ids The files.
 * @return {{known: Map<number, Object>, learn: Function}} Each by its id,
 *         and what to call with those the library handed over.
 */
function useFiles( ids ) {
	const known = useRef( new Map() );
	const asked = useRef( new Set() );
	const [ , draw ] = useState( 0 );
	const learn = ( files ) => {
		files.forEach( ( file ) =>
			known.current.set( Number( file.id ), file )
		);
		draw( ( times ) => times + 1 );
	};
	const missing = ids
		.filter(
			( id ) => ! known.current.has( id ) && ! asked.current.has( id )
		)
		.join();

	useEffect( () => {
		const library = window.wp?.media;

		if ( ! missing || ! library?.query ) {
			return;
		}

		const wanted = missing.split( ',' ).map( Number );

		wanted.forEach( ( id ) => asked.current.add( id ) );

		const found = library.query( {
			post__in: wanted,
			orderby: 'post__in',
			order: 'ASC',
			posts_per_page: -1,
		} );

		found.more().done( () => learn( found.toJSON() ) );
	}, [ missing ] );

	return { known: known.current, learn };
}

/**
 * One audio file playing at a time, until it ends or is stopped.
 *
 * @return {{playing: string, play: Function, stop: Function}} Which is
 *         playing, and what starts one and stops it.
 */
function usePlayer() {
	const sound = useRef( null );
	const [ playing, setPlaying ] = useState( '' );
	const silence = () => {
		sound.current?.pause();
		sound.current = null;
	};
	const stop = () => {
		silence();
		setPlaying( '' );
	};
	const play = ( key, url ) => {
		silence();

		const started = new window.Audio( url );
		const over = () => started === sound.current && stop();

		sound.current = started;
		setPlaying( key );
		started.addEventListener( 'ended', over );
		started.addEventListener( 'error', over );
		started.play()?.catch( over );
	};

	useEffect( () => silence, [] );

	return { playing, play, stop };
}

/**
 * A video, or a link's player, in a window.
 *
 * @param {Object}     props          The props.
 * @param {string}     props.title    What it is called.
 * @param {string}     [props.file]   A video file's address.
 * @param {string}     [props.player] A link's player, as HTML.
 * @param {() => void} props.onClose  Closes it.
 * @return {Element} The window.
 */
function Player( { title, file, player, onClose } ) {
	return h(
		Modal,
		{
			title,
			size: 'large',
			className: `${ BASE }__player`,
			onRequestClose: onClose,
		},
		// The package's own iframe, which the server made from the link's id:
		// never what somebody typed.
		player
			? h( RawHTML, null, player )
			: h( 'video', {
					src: file,
					controls: true,
					autoPlay: true,
					playsInline: true,
				} )
	);
}

/**
 * The gallery.
 *
 * @param {Object}                    props             The props.
 * @param {string|string[]}           props.kind        `audio`, `video` or `image`, or several.
 * @param {Object[]}                  props.value       The items, in order: `{ id, title, link }`.
 * @param {(items: Object[]) => void} props.onChange    Given the new list.
 * @param {(file: Object) => void}    [props.onFile]    Told of each file chosen, as the media library gives it.
 * @param {Object}                    [props.labels]    The words (MEDIA_LABELS).
 * @param {string}                    [props.className] A class beside the wrapper's own (`sugarcommerce-gallery`).
 * @return {Element} The gallery.
 */
export function MediaGallery( {
	kind,
	value,
	onChange,
	onFile = () => {},
	labels = {},
	className = '',
} ) {
	const words = { ...MEDIA_LABELS, ...labels };
	const kinds = [].concat( kind );
	const pictures = kinds.includes( 'image' );
	const items = withMore( [], value || [] );
	const { known, learn } = useFiles(
		items.map( ( { id } ) => Number( id ) )
	);
	const { playing, play, stop } = usePlayer();
	const [ open, setOpen ] = useState( null );

	// What is shown of one: its kind, empty until it is known which; its
	// title, its picture, what it is and what there is to play.
	const about = ( item ) => {
		const file = known.get( Number( item.id ) );
		const link = file?.mediaLink;
		const is = 1 === kinds.length ? kinds[ 0 ] : file?.type || '';

		return {
			is,
			title:
				item.title ||
				decodeEntities( file?.title || '' ) ||
				file?.filename ||
				'',
			cover: coverOf( file ),
			type: typeOf( file ),
			file: link || 'image' === is ? '' : file?.url || '',
			player: link?.player || '',
		};
	};
	const named = ( item ) =>
		about( item ).title ||
		worded( words.unnamed, {
			number:
				items.findIndex( ( one ) => keyOf( one ) === keyOf( item ) ) +
				1,
		} );

	const chosen = ( files ) => {
		const list = [].concat( files || [] ).filter( Boolean );

		learn( list );
		list.forEach( onFile );

		return list.map( ( file ) => ( {
			id: Number( file.id ),
			title: '',
			link: !! file.mediaLink,
		} ) );
	};

	// One in another's place, unless it is in the list already.
	const replace = ( item, next ) =>
		onChange(
			withMore(
				[],
				items.map( ( one ) =>
					keyOf( one ) === keyOf( item ) ? next : one
				)
			)
		);

	// What a tile shows; `over` is whether a play button can be over it, and
	// whether it is playing now.
	const picture = ( { is, cover, type, file }, over ) => {
		if ( cover ) {
			return h( 'img', { src: cover, alt: '', draggable: false } );
		}

		if ( ! ICONS[ is ] ) {
			return null;
		}

		// A moment in, where most have something to see.
		return 'video' === is && file
			? h( 'video', {
					src: `${ file }#t=0.5`,
					preload: 'metadata',
					muted: true,
					playsInline: true,
					tabIndex: -1,
				} )
			: h(
					'span',
					{ className: classes( `${ BASE }__type`, over ) },
					h( Icon, { icon: ICONS[ is ] } ),
					type
				);
	};

	const tile = ( item, at, { values, button } ) => {
		const shown = about( item );
		const key = keyOf( item );
		const sounding = playing === key;
		const plays = !! ( shown.file || shown.player );
		const main = ( onClick ) => [
			h(
				Button,
				{
					...button,
					key: 'image',
					'aria-label': worded( words.item, values ),
					label: worded( words.edit, values ),
					showTooltip: true,
					// Over its own title, cut short there, and nothing else.
					tooltipPosition: 'bottom',
					onClick: () => {
						stop();
						onClick();
					},
				},
				picture( shown, {
					'has-play': plays,
					'is-playing': sounding,
				} )
			),
			plays &&
				h( Button, {
					key: 'play',
					className: classes( `${ BASE }__play`, {
						'has-type':
							! shown.cover &&
							! ( 'video' === shown.is && shown.file ),
						'is-playing': sounding,
					} ),
					icon: sounding ? stopIcon : playIcon,
					label: worded( sounding ? words.stop : words.play, values ),
					// It would be over the picture, and the icon says it.
					showTooltip: false,
					onClick: () => {
						if ( sounding ) {
							stop();
						} else if ( 'audio' === shown.is && shown.file ) {
							play( key, shown.file );
						} else {
							stop();
							setOpen( {
								title: values.title,
								file: shown.file,
								player: shown.player,
							} );
						}
					},
				} ),
			! pictures &&
				h(
					'span',
					{ key: 'title', className: `${ BASE }__title` },
					shown.title
				),
		];

		return h( MediaUpload, {
			title: words.editTitle,
			allowedTypes: kinds,
			modalClass: TAKES_LINKS,
			value: Number( item.id ),
			onSelect: ( file ) => {
				if ( Number( file.id ) === Number( item.id ) ) {
					learn( [ file ] );
				} else {
					replace( item, chosen( file )[ 0 ] );
				}
			},
			// Its title may have been changed there without another file
			// being chosen.
			onClose: () => {
				const file = window.wp?.media
					?.attachment?.( Number( item.id ) )
					?.toJSON();

				if ( file?.url ) {
					learn( [ file ] );
				}
			},
			render: ( { open: library } ) => main( library ),
		} );
	};

	return h(
		'div',
		{
			className: [
				BASE,
				`${ BASE }--${ pictures ? 'pictures' : kinds[ 0 ] }`,
				className,
			]
				.filter( Boolean )
				.join( ' ' ),
		},
		items.length > 0 &&
			h(
				Tiles,
				{
					items,
					keyOf,
					words,
					wordsOf: ( item ) => ( { title: named( item ) } ),
					onChange: ( next ) => {
						if (
							playing &&
							! next.some( ( item ) => keyOf( item ) === playing )
						) {
							stop();
						}

						onChange( next );
					},
				},
				tile
			),
		h(
			MediaUploadCheck,
			null,
			h( MediaUpload, {
				title: words.addTitle,
				allowedTypes: kinds,
				modalClass: TAKES_LINKS,
				multiple: 'add',
				value: [],
				onSelect: ( files ) =>
					onChange( withMore( items, chosen( files ) ) ),
				render: ( { open: library } ) =>
					h(
						Button,
						{
							className: `${ BASE }__add`,
							__next40pxDefaultSize: true,
							onClick: () => {
								stop();
								library();
							},
						},
						words.add
					),
			} )
		),
		open &&
			h( Player, {
				...open,
				onClose: () => setOpen( null ),
			} )
	);
}
