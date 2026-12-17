/**
 * Audio or video for the block editor's sidebar, as tiles like the image
 * gallery's (gallery.js): files from the media library and, where links are
 * taken, players from the sites that make them.
 *
 * Source for a plugin's own build to import, as pickers.js is:
 *
 *     import { MediaGallery } from '…/sugarcommerce/fields/assets/js/block-editor/media-gallery';
 *
 *     <MediaGallery kind="audio" value={ items } onChange={ setItems } />
 *
 * A tile shows the file's picture from the media library -- an audio file's
 * cover art, a video's first frame -- or an icon and what it is (MP3, WAV),
 * with its title under it. Under the pointer it has a play button: audio
 * plays where it is until stopped, one at a time, and a video or a link
 * opens in a window. Pressing the tile opens the media library on the file,
 * where its title, caption and picture are changed; on a link, a small form.
 *
 * Each item is `{ id, url, title }`: a file's `id`, or a link's `url` with no
 * id, and a title of its own when it has one. Nothing is stored here. The
 * words are the caller's (`labels`), and the layout is gallery.css.
 */
import apiFetch from '@wordpress/api-fetch';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import {
	Button,
	Dropdown,
	Icon,
	Modal,
	TextControl,
} from '@wordpress/components';
import { resolveSelect, useSelect } from '@wordpress/data';
import {
	createElement as h,
	RawHTML,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import {
	audio,
	link as linkIcon,
	play as playIcon,
	video,
} from '@wordpress/icons';
import { addQueryArgs } from '@wordpress/url';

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
	addLink: 'Add from link',
	link: 'Link',
	linkHelp: '',
	title: 'Title',
	addButton: 'Add',
	saveButton: 'Save',
	failed: 'That link could not be checked. Try again.',
};

/** The icon of a file or a link without a picture. */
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
 * What tells one item from another: its file, or its link.
 *
 * @param {Object} item The item.
 * @return {string} It.
 */
export const keyOf = ( item ) =>
	Number( item.id ) > 0 ? `file-${ item.id }` : `link-${ item.url }`;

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
 * the one chosen for a video. WordPress gives its own icon for one without.
 *
 * @param {Object} file The file, as the media library gives it.
 * @return {string} Its address, empty for none.
 */
export function coverOf( file ) {
	const src = file?.thumb?.src || file?.image?.src || '';

	return src && src !== file.icon ? src : '';
}

/**
 * What kind of file it is, as people say it: MP3, WAV, MP4.
 *
 * @param {Object} file The file, as the media library gives it.
 * @return {string} It, empty when not known.
 */
export function typeOf( file ) {
	const name = String( file?.filename || file?.url || '' ).split( '?' )[ 0 ];
	const end = /\.([a-z0-9]{2,5})$/i.exec( name );

	return end ? end[ 1 ].toUpperCase() : '';
}

/**
 * The site a link is to, as people know it: youtube.com.
 *
 * @param {string} url The link.
 * @return {string} It, empty for what is no link.
 */
export function siteOf( url ) {
	try {
		return new URL( url ).hostname.replace( /^(www|open|m)\./, '' );
	} catch {
		return '';
	}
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
 * What WordPress knows of each link: its title and its picture, from the
 * site it is on.
 *
 * @param {string[]} urls The links.
 * @return {Object<string, Object>} Each by its address; nothing for one the
 *         site does not say.
 */
function useLinks( urls ) {
	return useSelect(
		( select ) => {
			const { getEmbedPreview } = select( 'core' );

			return Object.fromEntries(
				urls.map( ( url ) => [ url, getEmbedPreview( url ) || null ] )
			);
		},
		// eslint-disable-next-line react-hooks/exhaustive-deps -- The links, not the list they came in.
		[ urls.join( ' ' ) ]
	);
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
 * A link, typed or changed.
 *
 * It is checked where the caller says (`embed`), which answers with the
 * player it makes or why it makes none, and is named as its site names it
 * until somebody types a title. A new one can be the caller's own to make
 * something of first (`onLink`).
 *
 * @param {Object}                 props           The props.
 * @param {Object}                 [props.item]    The link being changed; none for a new one.
 * @param {string}                 props.embed     The REST route.
 * @param {string[]}               props.platforms The sites taken.
 * @param {Function}               [props.onLink]  Given what was typed: the item it makes of it, or nothing.
 * @param {Object}                 props.words     The words.
 * @param {(item: Object) => void} props.onSave    Given the link.
 * @return {Element} The form.
 */
function LinkForm( { item, embed, platforms, onLink, words, onSave } ) {
	const [ url, setUrl ] = useState( item?.url || '' );
	const [ title, setTitle ] = useState( item?.title || '' );
	const [ busy, setBusy ] = useState( false );
	const [ refused, setRefused ] = useState( '' );

	const save = async ( event ) => {
		event.preventDefault();
		setBusy( true );
		setRefused( '' );

		try {
			const typed = url.trim();
			const made = await onLink?.( typed );

			if ( made ) {
				onSave( made );

				return;
			}

			const player = await apiFetch( {
				path: addQueryArgs( embed, { url: typed, platforms } ),
			} );
			const address = player.url || typed;
			const same = address === item?.url;
			let name = title.trim();

			if ( '' === name || ( ! same && name === item?.title ) ) {
				const site = await resolveSelect( 'core' )
					.getEmbedPreview( address )
					.catch( () => null );

				name = decodeEntities( site?.title || '' );
			}

			onSave( { id: 0, url: address, title: name } );
		} catch ( error ) {
			setRefused( error?.message || words.failed );
			setBusy( false );
		}
	};

	return h(
		'form',
		{ className: `${ BASE }__link`, onSubmit: save },
		h( TextControl, {
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
			type: 'url',
			label: words.link,
			help: words.linkHelp || undefined,
			value: url,
			required: true,
			onChange: setUrl,
		} ),
		item &&
			h( TextControl, {
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
				label: words.title,
				value: title,
				onChange: setTitle,
			} ),
		refused && h( 'p', { role: 'alert' }, refused ),
		h(
			Button,
			{
				__next40pxDefaultSize: true,
				type: 'submit',
				variant: 'primary',
				isBusy: busy,
				disabled: busy || '' === url.trim(),
			},
			item ? words.saveButton : words.addButton
		)
	);
}

/**
 * A video or a link, playing in a window.
 *
 * @param {Object}     props           The props.
 * @param {string}     props.title     What it is called.
 * @param {string}     [props.file]    A video file's address.
 * @param {string}     [props.url]     A link.
 * @param {string}     props.embed     The REST route that answers with a link's player.
 * @param {string[]}   props.platforms The sites taken.
 * @param {Object}     props.words     The words.
 * @param {() => void} props.onClose   Closes it.
 * @return {Element} The window.
 */
function Player( { title, file, url, embed, platforms, words, onClose } ) {
	const [ player, setPlayer ] = useState( '' );
	const [ refused, setRefused ] = useState( '' );

	useEffect( () => {
		if ( url ) {
			apiFetch( {
				path: addQueryArgs( embed, { url, platforms, title } ),
			} ).then(
				( answer ) => setPlayer( answer.html || '' ),
				( error ) => setRefused( error?.message || words.failed )
			);
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Asked once, for the link it was opened on.
	}, [ url ] );

	return h(
		Modal,
		{
			title,
			size: 'large',
			className: `${ BASE }__player`,
			onRequestClose: onClose,
		},
		file &&
			h( 'video', {
				src: file,
				controls: true,
				autoPlay: true,
				playsInline: true,
			} ),
		// The package's own iframe, made from the link's id: never what was
		// typed.
		player && h( RawHTML, null, player ),
		refused && h( 'p', { role: 'alert' }, refused )
	);
}

/**
 * The gallery.
 *
 * @param {Object}                    props             The props.
 * @param {string}                    props.kind        `audio` or `video`.
 * @param {Object[]}                  props.value       The items, in order: `{ id, url, title }`.
 * @param {(items: Object[]) => void} props.onChange    Given the new list.
 * @param {(file: Object) => void}    [props.onFile]    Told of each file chosen, as the media library gives it.
 * @param {string}                    [props.embed]     The REST route a link is checked at (this package's `/embed`); none for files only.
 * @param {string[]}                  [props.platforms] The sites whose links are taken; every one it knows by default.
 * @param {Function}                  [props.onLink]    Given each new link as it was typed, before it is checked: a promise of the item the caller makes of it -- a file it has fetched, say -- or of nothing.
 * @param {Object}                    [props.labels]    The words (MEDIA_LABELS).
 * @param {string}                    [props.className] A class beside the wrapper's own (`sugarcommerce-gallery`).
 * @return {Element} The gallery.
 */
export function MediaGallery( {
	kind,
	value,
	onChange,
	onFile = () => {},
	embed = '',
	platforms = [],
	onLink,
	labels = {},
	className = '',
} ) {
	const words = { ...MEDIA_LABELS, ...labels };
	const items = withMore( [], value || [] );
	const { known, learn } = useFiles(
		items.filter( ( { id } ) => id > 0 ).map( ( { id } ) => Number( id ) )
	);
	const links = useLinks(
		items.filter( ( { id } ) => ! ( id > 0 ) ).map( ( { url } ) => url )
	);
	const { playing, play, stop } = usePlayer();
	const [ open, setOpen ] = useState( null );

	// What is shown of one: its title, its picture, what it is and what
	// there is to play.
	const about = ( item ) => {
		const file = item.id > 0 ? known.get( Number( item.id ) ) : null;
		const site = links[ item.url ];

		return item.id > 0
			? {
					title:
						item.title ||
						decodeEntities( file?.title || '' ) ||
						file?.filename ||
						'',
					cover: coverOf( file ),
					type: typeOf( file ),
					file: file?.url || '',
				}
			: {
					title: item.title || decodeEntities( site?.title || '' ),
					cover: site?.thumbnail_url || '',
					type: site?.provider_name || siteOf( item.url ),
					file: '',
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
			url: '',
			title: '',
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
	const picture = ( { cover, type, file }, over ) => {
		if ( cover ) {
			return h( 'img', { src: cover, alt: '', draggable: false } );
		}

		// A moment in, where most have something to see.
		return 'video' === kind && file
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
					h( Icon, { icon: ICONS[ kind ] || linkIcon } ),
					type
				);
	};

	const tile = ( item, at, { values, button } ) => {
		const shown = about( item );
		const key = keyOf( item );
		const sounding = playing === key;
		const plays = !! ( shown.file || ( ! ( item.id > 0 ) && embed ) );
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
							! ( 'video' === kind && shown.file ),
						'is-playing': sounding,
					} ),
					icon: sounding ? stopIcon : playIcon,
					label: worded( sounding ? words.stop : words.play, values ),
					// It would be over the picture, and the icon says it.
					showTooltip: false,
					onClick: () => {
						if ( sounding ) {
							stop();
						} else if ( 'audio' === kind && shown.file ) {
							play( key, shown.file );
						} else {
							stop();
							setOpen( {
								title: values.title,
								file: shown.file,
								url: item.url,
							} );
						}
					},
				} ),
			h(
				'span',
				{ key: 'title', className: `${ BASE }__title` },
				shown.title
			),
		];

		return item.id > 0
			? h( MediaUpload, {
					title: words.editTitle,
					allowedTypes: [ kind ],
					value: Number( item.id ),
					onSelect: ( file ) => {
						if ( Number( file.id ) === Number( item.id ) ) {
							learn( [ file ] );
						} else {
							replace( item, chosen( file )[ 0 ] );
						}
					},
					// Its title may have been changed there without another
					// file being chosen.
					onClose: () => {
						const file = window.wp?.media
							?.attachment?.( Number( item.id ) )
							?.toJSON();

						if ( file?.url ) {
							learn( [ file ] );
						}
					},
					render: ( { open: library } ) => main( library ),
				} )
			: h( Dropdown, {
					className: `${ BASE }__holder`,
					popoverProps: { placement: 'left-start' },
					renderToggle: ( { onToggle } ) => main( onToggle ),
					renderContent: ( { onClose } ) =>
						h( LinkForm, {
							item: { ...item, title: shown.title },
							embed,
							platforms,
							words,
							onSave: ( next ) => {
								replace( item, next );
								onClose();
							},
						} ),
				} );
	};

	return h(
		'div',
		{
			className: [ BASE, `${ BASE }--${ kind }`, className ]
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
				allowedTypes: [ kind ],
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
		embed &&
			h( Dropdown, {
				popoverProps: { placement: 'left-start' },
				renderToggle: ( { isOpen, onToggle } ) =>
					h(
						Button,
						{
							variant: 'link',
							'aria-expanded': isOpen,
							onClick: onToggle,
						},
						words.addLink
					),
				renderContent: ( { onClose } ) =>
					h( LinkForm, {
						embed,
						platforms,
						onLink,
						words,
						onSave: ( next ) => {
							onChange( withMore( items, [ next ] ) );
							onClose();
						},
					} ),
			} ),
		open &&
			h( Player, {
				...open,
				embed,
				platforms,
				words,
				onClose: () => setOpen( null ),
			} )
	);
}
