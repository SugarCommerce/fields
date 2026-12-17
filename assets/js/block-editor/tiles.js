/**
 * A grid of square tiles for the block editor's sidebar, to drag into order
 * and take out: what the galleries (gallery.js, media-gallery.js) are drawn
 * with. What is on a tile is the gallery's.
 *
 * From the keyboard, the arrow keys move the tile with the focus and Delete
 * takes it out.
 */
import { speak } from '@wordpress/a11y';
import { Button } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import {
	createElement as h,
	Fragment,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { closeSmall } from '@wordpress/icons';

import { moved } from './order';
import './gallery.css';

/** The class every part's is made from. */
export const BASE = 'sugarcommerce-gallery';

/**
 * What marks a tile being dragged as a gallery's: no other drop zone of the
 * editor's takes it for a file or a block.
 */
const DRAGGED = 'application/x-sugarcommerce-image';

/**
 * Some words with their numbers and names in them.
 *
 * @param {string} text   The words.
 * @param {Object} values Each `{name}` in them and its value.
 * @return {string} The words to show.
 */
export function worded( text, values ) {
	return Object.entries( values ).reduce(
		( said, [ name, value ] ) =>
			said.replace( `{${ name }}`, () => String( value ) ),
		text
	);
}

/**
 * The tiles.
 *
 * @param {Object}                 props           The props.
 * @param {Array}                  props.items     What each is of, in order.
 * @param {(item: *) => string}    props.keyOf     What tells one from another.
 * @param {Object}                 props.words     `remove`, `moved`, `removed` and `help`, each with `{number}`, `{total}` and what `wordsOf` gives.
 * @param {(item: *) => Object}    [props.wordsOf] What else is said of one: `{title}`.
 * @param {(items: Array) => void} props.onChange  Given the new order.
 * @param {Function}               props.children  Draws one: given it, its place, and `{ values, button }` -- the words' values, and what its main button has for the keyboard to work it.
 * @return {Element} The tiles.
 */
export function Tiles( {
	items,
	keyOf,
	words,
	wordsOf = () => ( {} ),
	onChange,
	children,
} ) {
	const helpId = useInstanceId( Tiles, BASE );
	const grid = useRef( null );

	// The one being dragged and the order it would leave; and the one to
	// give the focus back to, which a move takes it from.
	const [ drag, setDrag ] = useState( null );
	const focus = useRef( null );
	const shown = drag ? drag.order : items;

	useEffect( () => {
		if ( null === focus.current ) {
			return;
		}

		const tiles = grid.current?.querySelectorAll( `.${ BASE }__image` );

		(
			tiles?.[ Math.min( focus.current, tiles.length - 1 ) ] || null
		)?.focus();
		focus.current = null;
	} );

	const move = ( from, to ) => {
		if ( to < 0 || to >= items.length ) {
			return;
		}

		focus.current = to;
		onChange( moved( items, from, to - from ) );
		speak(
			worded( words.moved, {
				...wordsOf( items[ from ] ),
				number: to + 1,
				total: items.length,
			} )
		);
	};

	const remove = ( at ) => {
		focus.current = at;
		onChange( items.filter( ( item, index ) => index !== at ) );
		speak( worded( words.removed, wordsOf( items[ at ] ) ) );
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

	const placeOf = ( key ) =>
		drag.order.findIndex( ( item ) => keyOf( item ) === key );

	const accept = ( event ) => {
		if ( drag ) {
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
		}
	};

	const tile = ( item, at ) => {
		const key = keyOf( item );
		const values = {
			...wordsOf( item ),
			number: at + 1,
			total: shown.length,
		};

		return h(
			'li',
			{
				key,
				className: [
					`${ BASE }__item`,
					drag?.key === key && 'is-dragged',
				]
					.filter( Boolean )
					.join( ' ' ),
				draggable: true,
				onDragStart: ( event ) => {
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData( DRAGGED, key );

					// After the browser has taken its picture of it.
					setTimeout( () => setDrag( { key, order: items } ) );
				},
				onDragEnter: () => {
					if ( drag && drag.key !== key ) {
						const from = placeOf( drag.key );

						setDrag( {
							key: drag.key,
							order: moved(
								drag.order,
								from,
								placeOf( key ) - from
							),
						} );
					}
				},
				onDragEnd: () => setDrag( null ),
			},
			children( item, at, {
				values,
				button: {
					className: `${ BASE }__image`,
					'aria-describedby': helpId,
					onKeyDown: ( event ) => pressed( event, at ),
				},
			} ),
			h( Button, {
				className: `${ BASE }__remove`,
				icon: closeSmall,
				size: 'small',
				label: worded( words.remove, values ),
				// It would be over the tiles beside it, and a cross says it.
				showTooltip: false,
				onClick: () => remove( at ),
			} )
		);
	};

	return h(
		Fragment,
		null,
		h(
			'ul',
			{
				ref: grid,
				className: `${ BASE }__grid`,
				// Both, as a browser asks both whether it can be dropped.
				onDragEnter: accept,
				onDragOver: accept,
				onDrop: ( event ) => {
					if ( drag ) {
						event.preventDefault();
						onChange( drag.order );
						setDrag( null );
					}
				},
			},
			shown.map( tile )
		),
		h( 'span', { id: helpId, hidden: true }, words.help )
	);
}
