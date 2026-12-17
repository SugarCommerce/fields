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
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { Button } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { createElement as h, useRef } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';

import { BASE, Tiles, worded } from './tiles';

export { worded };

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
	const ids = joined( [], value || [] );
	const { known, learn } = usePictures( ids );

	const chosen = ( pictures ) => {
		const list = [].concat( pictures || [] );

		learn( list );

		return list.map( ( picture ) => Number( picture.id ) );
	};

	const image = ( id, { values, button }, open ) => {
		const src = thumbnail( known.get( id ) );
		const title = titleOf( known.get( id ) );

		return h(
			Button,
			{
				...button,
				'aria-label': worded( words.image, values ),
				label: title && worded( words.edit, { title } ),
				showTooltip: !! title,
				tooltipPosition: 'bottom',
				onClick: open,
			},
			src && h( 'img', { src, alt: '', draggable: false } )
		);
	};

	return h(
		'div',
		{ className: [ BASE, className ].filter( Boolean ).join( ' ' ) },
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
						Tiles,
						{ items: ids, keyOf: String, words, onChange },
						( id, at, parts ) => image( id, parts, open )
					),
			} ),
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
							className: `${ BASE }__add`,
							__next40pxDefaultSize: true,
							onClick: open,
						},
						words.add
					),
			} )
		)
	);
}
