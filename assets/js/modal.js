/**
 * A panel over the page: one module, no dependencies, for any script --
 * a storefront's cart drawer, its filters, a currency chooser -- imported
 * by its id (Modal::id(), `sugarcommerce-modal` unprefixed).
 *
 * - `openModal( dialog, options )`: a `<dialog>` shown as a modal. The
 *   browser keeps the keyboard inside it, Esc shuts it and the page behind
 *   is inert; this adds what each drawer otherwise writes again: the
 *   keyboard on the panel itself (not the first button in it, which some
 *   browsers would ring however it was opened), a click on the backdrop or
 *   on its close button shutting it, and the keyboard given back to what
 *   opened it, while that is still on the page.
 * - `closeModal( dialog, { giveBack } )`: shut it, the keyboard given back
 *   or not (not, when something else is opening over it).
 * - `tabStops( container )` and `keepFocusIn( container, event )`: Tab kept
 *   inside a panel the browser does not keep it in -- a popover, a menu.
 * - `swipeDown( options )`: a phone's sheet that follows a finger down
 *   from its top and goes if let go far enough down, or quickly.
 */

// What had the keyboard when each modal opened, to give it back to.
const openers = new WeakMap();

// The dialogs listened to, so a second openModal() adds nothing.
const ready = new WeakSet();

// How far a sheet is pulled before it goes, in px; and, pulled quickly
// (faster than SWIFT px a ms), how little.
const FAR = 80;
const SWIFT = 0.5;
const NUDGE = 24;

/**
 * Whether a dialog is shown as a modal, not in place: a browser without
 * `:modal` is taken to show it as one.
 *
 * @param {HTMLDialogElement} dialog The dialog.
 * @return {boolean} Whether it is.
 */
function isModal( dialog ) {
	try {
		return dialog.matches( ':modal' );
	} catch {
		return dialog.open;
	}
}

/**
 * Listen to a dialog, once: a click on its backdrop -- the panel fills the
 * dialog, so a click on the dialog itself is a click around it -- or on
 * what `closeOn` matches shuts it, and shut, the keyboard goes back.
 *
 * @param {HTMLDialogElement} dialog  The dialog.
 * @param {string}            closeOn A selector for its close buttons.
 */
function listen( dialog, closeOn ) {
	if ( ready.has( dialog ) ) {
		return;
	}

	ready.add( dialog );

	dialog.addEventListener( 'click', ( event ) => {
		const backdrop = event.target === dialog && isModal( dialog );
		const button = closeOn && event.target.closest?.( closeOn );

		if ( backdrop || ( button && dialog.contains( button ) ) ) {
			dialog.close();
		}
	} );

	dialog.addEventListener( 'close', () => {
		const opener = openers.get( dialog );

		openers.delete( dialog );

		if ( opener && opener.isConnected && opener.focus ) {
			opener.focus( { preventScroll: true } );
		}
	} );
}

/**
 * Show a dialog as a modal, with the keyboard in it.
 *
 * @param {HTMLDialogElement} dialog            The dialog.
 * @param {Object}            [options]         How.
 * @param {Element}           [options.focus]   What gets the keyboard: the dialog itself
 *                                              (give it `tabindex="-1"`) when not said.
 * @param {string}            [options.closeOn] A selector for its close buttons.
 * @param {Element|null}      [options.opener]  What gets the keyboard back: what had it
 *                                              when not said. Say it where a click opens
 *                                              it, as a click does not focus a button in
 *                                              every browser.
 * @return {boolean} Whether there was one to show (none, or a browser with
 *                   no modal dialogs, is false).
 */
export function openModal( dialog, { focus, closeOn = '', opener } = {} ) {
	if ( ! dialog || typeof dialog.showModal !== 'function' ) {
		return false;
	}

	listen( dialog, closeOn );

	if ( dialog.open ) {
		return true;
	}

	openers.set(
		dialog,
		opener === undefined ? dialog.ownerDocument.activeElement : opener
	);
	dialog.showModal();
	( focus || dialog ).focus( { preventScroll: true } );

	return true;
}

/**
 * Shut a dialog.
 *
 * @param {HTMLDialogElement} dialog             The dialog.
 * @param {Object}            [options]          How.
 * @param {boolean}           [options.giveBack] Whether the keyboard goes back to what
 *                                               opened it: not when something else is
 *                                               opening over it. Default true.
 */
export function closeModal( dialog, { giveBack = true } = {} ) {
	if ( ! dialog || ! dialog.open ) {
		return;
	}

	if ( ! giveBack ) {
		openers.delete( dialog );
	}

	dialog.close();
}

const FOCUSABLE =
	'a[href], button, input, select, textarea, summary, [tabindex], [contenteditable="true"]';

/**
 * What the keyboard reaches in a container, in order, as Tab goes: what can
 * take it, not switched off, shown; a group of radios is one stop, the one
 * chosen (the first, with none chosen).
 *
 * @param {Element} container The panel.
 * @return {HTMLElement[]} The stops.
 */
export function tabStops( container ) {
	if ( ! container ) {
		return [];
	}

	return Array.from( container.querySelectorAll( FOCUSABLE ) ).filter(
		( element ) => {
			if (
				element.disabled ||
				element.getAttribute( 'tabindex' ) === '-1' ||
				element.closest( '[hidden], [inert]' ) ||
				element.getClientRects().length === 0
			) {
				return false;
			}

			if ( element.type !== 'radio' || ! element.name ) {
				return true;
			}

			const group = Array.from(
				container.querySelectorAll( 'input[type="radio"]' )
			).filter( ( radio ) => radio.name === element.name );

			return (
				element === ( group.find( ( r ) => r.checked ) || group[ 0 ] )
			);
		}
	);
}

/**
 * Keep Tab inside a container: on from its last stop to its first, and back
 * from its first (or from the container itself) to its last. Call it from a
 * keydown listener; anything but Tab is left alone.
 *
 * @param {Element}       container The panel.
 * @param {KeyboardEvent} event     The key.
 * @return {boolean} Whether it moved the keyboard.
 */
export function keepFocusIn( container, event ) {
	if ( ! container || event.key !== 'Tab' ) {
		return false;
	}

	const list = tabStops( container );
	const first = list[ 0 ];
	const last = list[ list.length - 1 ];
	let to = null;

	if ( ! first ) {
		return false;
	}

	if ( event.shiftKey ) {
		to = event.target === first || event.target === container ? last : null;
	} else {
		to = event.target === last ? first : null;
	}

	if ( ! to ) {
		return false;
	}

	event.preventDefault();
	to.focus( { preventScroll: true } );

	return true;
}

/**
 * Sheets that follow a finger, or a pointer, down from their top, and go if
 * let go far enough down, or quickly; let go short, they spring back. It
 * listens on the document, so sheets drawn later are covered: call it once
 * for a kind of sheet. A press on a control in the top is the control's.
 *
 * @param {Object}   options        Which sheets.
 * @param {string}   options.handle A selector for what is pulled (a sheet's top).
 * @param {Function} options.sheet  `( handle ) => Element|null`: the sheet a handle
 *                                  moves, or null for none to move now (a sheet
 *                                  shut, or shown as a popover on a wide screen).
 * @param {Function} options.close  `( sheet ) => void`: shut it.
 * @return {Function} Stops listening.
 */
export function swipeDown( { handle, sheet, close } ) {
	let drag = null;

	const grab = ( event ) => {
		const top = event.target.closest?.( handle );
		const moved =
			top && ! event.target.closest( 'button, a, input' )
				? sheet( top )
				: null;

		if ( ! moved ) {
			return;
		}

		drag = {
			sheet: moved,
			id: event.pointerId,
			y: event.clientY,
			at: event.timeStamp,
			by: 0,
		};
		top.setPointerCapture?.( event.pointerId );
		moved.style.setProperty( 'transition', 'none' );
	};

	const pull = ( event ) => {
		if ( ! drag || event.pointerId !== drag.id ) {
			return;
		}

		drag.by = Math.max( 0, event.clientY - drag.y );
		drag.sheet.style.setProperty( 'translate', `0 ${ drag.by }px` );
	};

	const letGo = ( event ) => {
		if ( ! drag || event.pointerId !== drag.id ) {
			return;
		}

		const { sheet: moved, by, at } = drag;
		const quick = by / Math.max( 1, event.timeStamp - at ) > SWIFT;

		drag = null;
		moved.style.removeProperty( 'transition' );
		moved.style.removeProperty( 'translate' );

		if ( by > FAR || ( quick && by > NUDGE ) ) {
			close( moved );
		}
	};

	const listeners = {
		pointerdown: grab,
		pointermove: pull,
		pointerup: letGo,
		pointercancel: letGo,
	};

	Object.entries( listeners ).forEach( ( [ type, listener ] ) =>
		document.addEventListener( type, listener )
	);

	return () =>
		Object.entries( listeners ).forEach( ( [ type, listener ] ) =>
			document.removeEventListener( type, listener )
		);
}
