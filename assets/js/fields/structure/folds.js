/**
 * The folds in a repeater's rows (Rows::render_folds()): what each holds,
 * said after its heading as the fields in it change, and one with a toggle
 * on its heading, which can be opened while the toggle is on.
 */

import { bound, ours } from '../../lib/dom';
import Repeater from './repeater';

/**
 * Say what a fold holds.
 *
 * @param {Element} target Where it is said.
 */
function say( target ) {
	let parts = [];

	try {
		parts = JSON.parse( target.dataset.summary || '[]' );
	} catch {
		parts = [];
	}

	const said = Repeater.summaryOf(
		target.closest( '.field-kit__repeater-row' ),
		parts
	);

	target.textContent = said || target.dataset.none || '';
	target.classList.toggle( 'is-none', ! said );
}

/**
 * Say again what every fold over an element holds: those of its row, and of
 * the row that one is in.
 *
 * @param {EventTarget|null} element Where something changed.
 */
function follow( element ) {
	let row = element?.closest?.( '.field-kit__repeater-row' );

	while ( row ) {
		ours( row, '.field-kit__repeater-fold-summary' ).forEach( say );
		row = row.parentElement?.closest( '.field-kit__repeater-row' );
	}
}

const Folds = {
	/**
	 * Say what the folds in a root hold.
	 *
	 * @param {Element|Document} root Where to look.
	 */
	init( root ) {
		ours( root, '.field-kit__repeater-fold-summary' ).forEach( say );

		// Nothing to follow on a page with no folds.
		if (
			! ours( root, '.field-kit__repeater-fold' ).length ||
			bound( document, 'folds' )
		) {
			return;
		}

		[ 'input', 'change', 'field-kit:change' ].forEach( ( type ) =>
			document.addEventListener( type, ( event ) =>
				follow( event.target )
			)
		);

		document.addEventListener( 'change', function ( event ) {
			const fold = event.target.closest?.(
				'.field-kit__repeater-fold-switch'
			)?.parentElement;

			if ( fold ) {
				const on = event.target.checked;
				const trigger = fold.querySelector(
					'.privacy-settings-accordion-trigger'
				);

				trigger.disabled = ! on;
				trigger.setAttribute( 'aria-expanded', String( on ) );
				fold.querySelector(
					':scope > .field-kit__repeater-fold-panel'
				).hidden = ! on;
			}
		} );

		// A row put in a list, or taken out of one, changes how many it has.
		new window.MutationObserver( ( records ) =>
			records.forEach( ( { target } ) => {
				if ( target.matches?.( '.field-kit__repeater-rows' ) ) {
					follow( target );
				}
			} )
		).observe( document.documentElement, {
			childList: true,
			subtree: true,
		} );
	},
};

export default Folds;
