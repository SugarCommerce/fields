/**
 * A gallery for the block editor's sidebar: the pictures chosen, as a grid
 * of squares to drag into order, and the media library to add to them.
 *
 * Source for a plugin's own build to import, as pickers.js is:
 *
 *     import { ImageGallery } from '…/sugarcommerce/fields/assets/js/block-editor/gallery';
 *
 *     <ImageGallery value={ ids } onChange={ setIds } />
 *
 * A picture is pressed to open WordPress's own gallery window, where they
 * can be put in order too and each one's alt text and caption written; the
 * button under them adds more. From the keyboard, the arrow keys move the
 * picture with the focus and Delete takes it out.
 *
 * What is kept is the list of ids; nothing is stored here. The words are the
 * caller's (`labels`, English when left out), and the layout is gallery.css.
 */
import { speak } from '@wordpress/a11y';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { Button } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { useSelect } from '@wordpress/data';
import {
	createElement as h,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { closeSmall } from '@wordpress/icons';

import { moved } from './order';
import './gallery.css';

/** The gallery's words, unless the caller gives its own. */
export const GALLERY_LABELS = {
	add: 'Add images',
	addTitle: 'Add images to the gallery',
	editTitle: 'Edit gallery',
	// `{number}` and `{total}`: which picture, of how many.
	image: 'Image {number} of {total}',
	// `{title}`: the picture's, shown over it under the pointer.
	edit: 'Edit {title}',
	remove: 'Remove image {number}',
	moved: 'Image moved to {number} of {total}',
	removed: 'Image removed',
	help: 'Press the arrow keys to move this image, or Delete to remove it.',
};

/**
 * What marks a picture being dragged as this gallery's: no other drop zone
 * of the editor's takes it for a file or a block.
 */
const DRAGGED = 'application/x-sugarcommerce-image';

/**
 * Some words with their numbers in them.
 *
 * @param {string} text    The words.
 * @param {Object} numbers Each `{name}` in them and its value.
 * @return {string} The words to show.
 */
export function worded( text, numbers ) {
	return Object.entries( numbers ).reduce(
		( said, [ name, value ] ) =>
			said.replace( `{${ name }}`, String( value ) ),
		text
	);
}

/**
 * A list with more ids at its end, each in it once.
 *
 * @param {number[]} ids  The list.
 * @param {number[]} more What was chosen.
 * @return {number[]} A new list.
 */
export function joined( ids, more ) {
	return [ ...new Set( [ ...ids, ...more ].map( Number ) ) ].filter(
		Boolean
	);
}

/**
 * The address of a small copy of a picture.
 *
 * As the REST API gives a picture, or as the media library hands one over.
 *
 * @param {Object} picture The picture.
 * @return {string} Its address.
 */
export function thumbnail( picture ) {
	const sizes = picture?.media_details?.sizes || picture?.sizes || {};
	const size = sizes.medium || sizes.thumbnail;

	return (
		size?.source_url ||
		size?.url ||
		picture?.source_url ||
		picture?.url ||
		''
	);
}

/**
 * What a picture is called.
 *
 * @param {Object} picture The picture, from either.
 * @return {string} Its title, empty when there is none.
 */
export function titleOf( picture ) {
	return decodeEntities( picture?.title?.rendered ?? picture?.title ?? '' );
}

/**
 * What is known of each picture: asked of the REST API, and kept once known,
 * so moving one or taking one out never leaves the rest blank while the
 * list is asked for again.
 *
 * @param {number[]} ids The pictures.
 * @return {{known: Map<number, Object>, learn: Function}} Each by its id,
 *         and what to call with those the media library handed over.
 */
function usePictures( ids ) {
	const known = useRef( new Map() );
	const asked = [ ...ids ].sort( ( a, b ) => a - b ).join();
	const found = useSelect(
		( select ) =>
			asked
				? select( 'core' ).getEntityRecords( 'postType', 'attachment', {
						include: asked.split( ',' ).map( Number ),
						per_page: -1,
						context: 'view',
					} )
				: null,
		[ asked ]
	);
	const learn = ( pictures ) =>
		pictures.forEach( ( picture ) =>
			known.current.set( Number( picture.id ), picture )
		);

	learn( found || [] );

	return { known: known.current, learn };
}

/**
 * The gallery.
 *
 * @param {Object}                  props             The props.
 * @param {number[]}                props.value       The pictures' ids, in order.
 * @param {(ids: number[]) => void} props.onChange    Given the new list.
 * @param {Object}                  [props.labels]    The words (GALLERY_LABELS).
 * @param {string}                  [props.className] A class beside the wrapper's own (`sugarcommerce-gallery`).
 * @return {Element} The gallery.
 */
export function ImageGallery( {
	value,
	onChange,
	labels = {},
	className = '',
} ) {
	const words = { ...GALLERY_LABELS, ...labels };
	const base = 'sugarcommerce-gallery';
	const ids = joined( [], value || [] );
	const { known, learn } = usePictures( ids );
	const helpId = useInstanceId( ImageGallery, base );
	const grid = useRef( null );

	// The one being dragged and the order it would leave; and the one to
	// give the focus back to, which a move takes it from.
	const [ drag, setDrag ] = useState( null );
	const focus = useRef( null );
	const shown = drag ? drag.order : ids;

	useEffect( () => {
		if ( null === focus.current ) {
			return;
		}

		const items = grid.current?.querySelectorAll( `.${ base }__image` );

		(
			items?.[ Math.min( focus.current, items.length - 1 ) ] || null
		)?.focus();
		focus.current = null;
	} );

	const chosen = ( pictures ) => {
		const list = [].concat( pictures || [] );

		learn( list );

		return list.map( ( picture ) => Number( picture.id ) );
	};

	const move = ( from, to ) => {
		if ( to < 0 || to >= ids.length ) {
			return;
		}

		focus.current = to;
		onChange( moved( ids, from, to - from ) );
		speak( worded( words.moved, { number: to + 1, total: ids.length } ) );
	};

	const remove = ( at ) => {
		focus.current = at;
		onChange( ids.filter( ( id, index ) => index !== at ) );
		speak( words.removed );
	};

	const pressed = ( event, at ) => {
		const step = {
			ArrowLeft: -1,
			ArrowUp: -1,
			ArrowRight: 1,
			ArrowDown: 1,
		}[ event.key ];

		if ( step ) {
			event.preventDefault();
			move( at, at + step );
		} else if ( 'Delete' === event.key || 'Backspace' === event.key ) {
			event.preventDefault();
			remove( at );
		}
	};

	const image = ( id, at, open ) => {
		const numbers = { number: at + 1, total: shown.length };
		const src = thumbnail( known.get( id ) );
		const title = titleOf( known.get( id ) );

		return h(
			'li',
			{
				key: id,
				className: [
					`${ base }__item`,
					drag?.id === id && 'is-dragged',
				]
					.filter( Boolean )
					.join( ' ' ),
				draggable: true,
				onDragStart: ( event ) => {
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData( DRAGGED, String( id ) );

					// After the browser has taken its picture of it.
					setTimeout( () => setDrag( { id, order: ids } ) );
				},
				onDragEnter: () => {
					if ( drag && drag.id !== id ) {
						setDrag( {
							id: drag.id,
							order: moved(
								drag.order,
								drag.order.indexOf( drag.id ),
								drag.order.indexOf( id ) -
									drag.order.indexOf( drag.id )
							),
						} );
					}
				},
				onDragEnd: () => setDrag( null ),
			},
			h(
				Button,
				{
					className: `${ base }__image`,
					'aria-label': worded( words.image, numbers ),
					'aria-describedby': helpId,
					label: title && worded( words.edit, { title } ),
					showTooltip: !! title,
					tooltipPosition: 'top',
					onClick: open,
					onKeyDown: ( event ) => pressed( event, at ),
				},
				src && h( 'img', { src, alt: '', draggable: false } )
			),
			h( Button, {
				className: `${ base }__remove`,
				icon: closeSmall,
				size: 'small',
				label: worded( words.remove, numbers ),
				tooltipPosition: 'top',
				onClick: () => remove( at ),
			} )
		);
	};

	return h(
		'div',
		{ className: [ base, className ].filter( Boolean ).join( ' ' ) },
		ids.length > 0 &&
			h( MediaUpload, {
				title: words.editTitle,
				allowedTypes: [ 'image' ],
				multiple: true,
				gallery: true,
				value: ids,
				onSelect: ( pictures ) =>
					onChange( joined( [], chosen( pictures ) ) ),
				render: ( { open } ) =>
					h(
						'ul',
						{
							ref: grid,
							className: `${ base }__grid`,
							onDragOver: ( event ) => {
								if ( drag ) {
									event.preventDefault();
									event.dataTransfer.dropEffect = 'move';
								}
							},
							onDrop: ( event ) => {
								if ( drag ) {
									event.preventDefault();
									onChange( drag.order );
									setDrag( null );
								}
							},
						},
						shown.map( ( id, at ) => image( id, at, open ) )
					),
			} ),
		h( 'span', { id: helpId, hidden: true }, words.help ),
		h(
			MediaUploadCheck,
			null,
			h( MediaUpload, {
				title: words.addTitle,
				allowedTypes: [ 'image' ],
				multiple: 'add',
				value: [],
				onSelect: ( pictures ) =>
					onChange( joined( ids, chosen( pictures ) ) ),
				render: ( { open } ) =>
					h(
						Button,
						{
							className: `${ base }__add`,
							__next40pxDefaultSize: true,
							onClick: open,
						},
						words.add
					),
			} )
		)
	);
}
