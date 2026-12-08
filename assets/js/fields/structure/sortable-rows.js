/**
 * A sortable's own rows (SortableType's `row`): what a row list does on top
 * of the reorder every list has.
 *
 * - Dragged by its handle the row is lifted where it is and follows the
 *   pointer up and down the list -- a finger's as well as a mouse's, as
 *   these are pointer events -- while a gap the row's height moves past a
 *   row as soon as the pointer is over it. Let go, it drops into the gap.
 * - Each move, by the handle's arrow keys or by a drag, is said aloud
 *   ("Stripe moved to 2 of 4."), and an arrow key at an end says so.
 * - A row switched off is `is-off`; at least `data-min` stay on, the last
 *   one ticked back with the list's words.
 * - With `data-lead`, the first row on -- the first that says
 *   `data-prefer`, else the first -- shows its `[data-sortable-lead]`.
 */

import { announce } from '../../lib/dom';

const ROW = ':scope > .field-kit__sortable-row';

const Rows = {
	/**
	 * Fill a sentence's %1$s, %2$s… (and a lone %s).
	 *
	 * @param {string} words The sentence.
	 * @param {Array}  args  What goes in.
	 * @return {string} The sentence filled.
	 */
	fill( words, args ) {
		let next = 0;

		return String( words || '' ).replace(
			/%(?:(\d+)\$)?s/g,
			( match, place ) =>
				String( args[ place ? Number( place ) - 1 : next++ ] ?? '' )
		);
	},

	/**
	 * The list's rows, in order.
	 *
	 * @param {Element} list The list.
	 * @return {Element[]} Them.
	 */
	rows( list ) {
		return Array.from( list.querySelectorAll( ROW ) );
	},

	/**
	 * Whether a row is switched on: it is when it has no switch.
	 *
	 * @param {Element} row The row.
	 * @return {boolean} Whether it is.
	 */
	isOn( row ) {
		const box = row.querySelector(
			'.field-kit__sortable-switch input[type="checkbox"]'
		);

		return ! box || box.checked;
	},

	/**
	 * Say something about the list.
	 *
	 * @param {Element} list  The list.
	 * @param {string}  words What to say.
	 */
	say( list, words ) {
		announce(
			list.parentElement.querySelector(
				':scope > .field-kit__sortable-status'
			),
			words
		);
	},

	/**
	 * A row has moved: said aloud, and the form told.
	 *
	 * @param {Element} list The list.
	 * @param {Element} row  The row.
	 */
	moved( list, row ) {
		const all = Rows.rows( list );

		Rows.say(
			list,
			Rows.fill( list.dataset.moved, [
				row.dataset.label,
				all.indexOf( row ) + 1,
				all.length,
			] )
		);
		list.dispatchEvent(
			new window.Event( 'field-kit:change', { bubbles: true } )
		);
	},

	/**
	 * An arrow key at an end of the list: nowhere to go, said aloud.
	 *
	 * @param {Element} list     The list.
	 * @param {Element} row      The row.
	 * @param {boolean} backward Whether it was going up.
	 */
	edge( list, row, backward ) {
		Rows.say(
			list,
			Rows.fill( backward ? list.dataset.first : list.dataset.last, [
				row.dataset.label,
			] )
		);
	},

	/**
	 * Mark the rows switched off and the one that leads.
	 *
	 * @param {Element} list The list.
	 */
	refresh( list ) {
		const all = Rows.rows( list );
		const on = all.filter( Rows.isOn );
		const lead =
			on.find( ( row ) => '1' === row.dataset.prefer ) || on[ 0 ];

		all.forEach( ( row ) => {
			row.classList.toggle( 'is-off', ! Rows.isOn( row ) );

			if ( list.dataset.lead ) {
				row.querySelectorAll( '[data-sortable-lead]' ).forEach(
					( mark ) => {
						mark.hidden = row !== lead;
					}
				);
			}
		} );
	},

	/**
	 * Wire one list: its switches and its drag.
	 *
	 * @param {Element}  list  The list.
	 * @param {Function} after Called with the list once a row is dropped
	 *                         somewhere new (Reorder.sync).
	 */
	bind( list, after ) {
		list.addEventListener( 'change', ( event ) => {
			const box = event.target.closest(
				'.field-kit__sortable-switch input[type="checkbox"]'
			);

			if ( ! box || ! list.contains( box ) ) {
				return;
			}

			const min = Number( list.dataset.min || 0 );

			if (
				! box.checked &&
				Rows.rows( list ).filter( Rows.isOn ).length < min
			) {
				box.checked = true;
				Rows.say( list, list.dataset.minMessage || '' );
			}

			Rows.refresh( list );
		} );

		list.addEventListener( 'pointerdown', ( event ) => {
			const handle = event.target.closest( '.field-kit__drag-handle' );
			const row = handle && handle.closest( '.field-kit__sortable-row' );

			if ( row && row.parentNode === list && event.button < 1 ) {
				Rows.lift( list, row, event, after );
			}
		} );

		Rows.refresh( list );
	},

	/**
	 * Drag a row by its handle.
	 *
	 * Followed on the document rather than captured by the handle: moving
	 * the row takes the handle out of the page for a moment, and a capture
	 * does not survive that.
	 *
	 * @param {Element}      list  The list.
	 * @param {Element}      row   The row.
	 * @param {PointerEvent} event The press.
	 * @param {Function}     after Called with the list once it is dropped
	 *                             somewhere new.
	 */
	lift( list, row, event, after ) {
		const start = Rows.rows( list ).indexOf( row );
		const box = row.getBoundingClientRect();
		const grab = event.clientY - box.top;
		const gap = document.createElement( 'li' );
		let lastY = event.clientY;
		let down = false;

		event.preventDefault();

		gap.className = 'field-kit__sortable-gap';
		gap.style.height = box.height + 'px';
		row.after( gap );

		row.classList.add( 'is-dragging' );
		list.classList.add( 'is-dragging' );
		Object.assign( row.style, {
			position: 'fixed',
			left: box.left + 'px',
			top: box.top + 'px',
			width: box.width + 'px',
			zIndex: '100000',
		} );

		const others = () =>
			Rows.rows( list ).filter( ( other ) => other !== row );

		const move = ( drag ) => {
			if ( drag.pointerId !== event.pointerId ) {
				return;
			}

			const y = drag.clientY;
			const bounds = list.getBoundingClientRect();

			row.style.top =
				Math.min(
					Math.max( y - grab, bounds.top ),
					bounds.bottom - box.height
				) + 'px';

			if ( y !== lastY ) {
				down = y > lastY;
				lastY = y;
			}

			const among = others();
			const over = among.find( ( other ) => {
				const at = other.getBoundingClientRect();

				return y >= at.top && y < at.bottom;
			} );

			if ( over ) {
				if ( down && over.nextElementSibling !== gap ) {
					over.after( gap );
				} else if ( ! down && gap.nextElementSibling !== over ) {
					list.insertBefore( gap, over );
				}
			} else if ( among.length ) {
				const first = among[ 0 ];
				const last = among[ among.length - 1 ];

				if ( y < first.getBoundingClientRect().top ) {
					list.insertBefore( gap, first );
				} else if ( y >= last.getBoundingClientRect().bottom ) {
					last.after( gap );
				}
			}
		};

		const end = ( done ) => {
			if ( done.pointerId !== event.pointerId ) {
				return;
			}

			document.removeEventListener( 'pointermove', move );
			document.removeEventListener( 'pointerup', end );
			document.removeEventListener( 'pointercancel', end );

			gap.replaceWith( row );
			[ 'position', 'left', 'top', 'width', 'zIndex' ].forEach(
				( key ) => {
					row.style[ key ] = '';
				}
			);
			row.classList.remove( 'is-dragging' );
			list.classList.remove( 'is-dragging' );

			if ( Rows.rows( list ).indexOf( row ) !== start ) {
				after( list );
				Rows.moved( list, row );
			}
		};

		document.addEventListener( 'pointermove', move );
		document.addEventListener( 'pointerup', end );
		document.addEventListener( 'pointercancel', end );
	},
};

export default Rows;
