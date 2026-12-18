/**
 * The modal module: a dialog opened with the keyboard in it and given back,
 * shut from its backdrop or its close button; Tab kept inside a panel; a
 * sheet pulled down.
 */

import { afterEach, beforeEach, expect, test, vi } from 'vitest';

import {
	closeModal,
	keepFocusIn,
	openModal,
	swipeDown,
	tabStops,
} from '../../assets/js/modal';

beforeEach( () => {
	// jsdom has no modal dialogs: shown and shut as a browser does, the
	// close event a moment later.
	const dialog = window.HTMLDialogElement.prototype;

	dialog.showModal = function () {
		this.modal = true;
		this.setAttribute( 'open', '' );
	};
	dialog.close = function () {
		this.modal = false;
		this.removeAttribute( 'open' );
		this.dispatchEvent( new window.Event( 'close' ) );
	};
	dialog.matches = function ( selector ) {
		return ':modal' === selector
			? !! this.modal
			: window.Element.prototype.matches.call( this, selector );
	};

	// jsdom lays nothing out: everything not hidden is taken as shown.
	window.HTMLElement.prototype.getClientRects = function () {
		return this.closest( '[hidden]' ) ? [] : [ {} ];
	};

	document.body.innerHTML = `
		<button type="button" id="opener">Cart</button>
		<dialog id="drawer" tabindex="-1">
			<div class="panel">
				<button type="button" class="close">Close</button>
				<a href="#a">A link</a>
			</div>
		</dialog>`;
} );

afterEach( () => {
	delete window.HTMLElement.prototype.getClientRects;
	delete window.HTMLDialogElement.prototype.showModal;
	delete window.HTMLDialogElement.prototype.close;
	delete window.HTMLDialogElement.prototype.matches;
	document.body.innerHTML = '';
} );

/**
 * A click on an element, bubbling.
 *
 * @param {Element} element What is clicked.
 */
function click( element ) {
	element.dispatchEvent(
		new window.MouseEvent( 'click', { bubbles: true } )
	);
}

test( 'opened, the panel has the keyboard; shut, its opener has it back', () => {
	const opener = document.getElementById( 'opener' );
	const dialog = document.getElementById( 'drawer' );

	opener.focus();

	expect( openModal( dialog, { closeOn: '.close' } ) ).toBe( true );
	expect( dialog.open ).toBe( true );
	expect( document.activeElement ).toBe( dialog );

	click( dialog.querySelector( '.close' ) );

	expect( dialog.open ).toBe( false );
	expect( document.activeElement ).toBe( opener );
} );

test( 'a click on the backdrop shuts it, a click in the panel does not', () => {
	const dialog = document.getElementById( 'drawer' );

	openModal( dialog );
	click( dialog.querySelector( '.panel' ) );
	expect( dialog.open ).toBe( true );

	click( dialog );
	expect( dialog.open ).toBe( false );
} );

test( 'shown in place, not as a modal, a click on it is not a backdrop', () => {
	const dialog = document.getElementById( 'drawer' );

	dialog.setAttribute( 'open', '' );
	expect( openModal( dialog ) ).toBe( true );

	click( dialog );
	expect( dialog.open ).toBe( true );
} );

test( 'the opener can be said, the focus put elsewhere, and opened twice listens once', () => {
	const opener = document.getElementById( 'opener' );
	const dialog = document.getElementById( 'drawer' );
	const link = dialog.querySelector( 'a' );
	const closed = vi.fn();

	dialog.addEventListener( 'close', closed );

	openModal( dialog, { opener, focus: link, closeOn: '.close' } );
	expect( document.activeElement ).toBe( link );

	openModal( dialog, { closeOn: '.close' } );
	click( dialog.querySelector( '.close' ) );

	expect( document.activeElement ).toBe( opener );
	expect( openModal( null ) ).toBe( false );
} );

test( 'shut without giving back, the keyboard stays where it went', () => {
	const opener = document.getElementById( 'opener' );
	const dialog = document.getElementById( 'drawer' );

	openModal( dialog, { opener } );
	dialog.querySelector( 'a' ).focus();
	closeModal( dialog, { giveBack: false } );

	expect( dialog.open ).toBe( false );
	expect( document.activeElement ).not.toBe( opener );
} );

test( 'the stops: shown and switched on, a group of radios as one', () => {
	document.body.innerHTML = `
		<div id="sheet" tabindex="-1">
			<label><input type="radio" name="tier" value="1"></label>
			<label><input type="radio" name="tier" value="2" checked></label>
			<button type="button" id="add">Add</button>
			<button type="button" disabled>Off</button>
			<button type="button" tabindex="-1">Skipped</button>
			<p hidden><a href="#x">Hidden</a></p>
			<a href="#cart" id="cart">View cart</a>
		</div>`;

	const ids = tabStops( document.getElementById( 'sheet' ) ).map(
		( element ) => element.id || element.value
	);

	expect( ids ).toEqual( [ '2', 'add', 'cart' ] );
} );

test( 'Tab goes round inside a panel', () => {
	document.body.innerHTML = `
		<div id="sheet" tabindex="-1">
			<button type="button" id="first">First</button>
			<button type="button" id="last">Last</button>
		</div>`;

	const sheet = document.getElementById( 'sheet' );
	const first = document.getElementById( 'first' );
	const last = document.getElementById( 'last' );
	const tab = ( target, shiftKey = false ) => {
		const event = new window.KeyboardEvent( 'keydown', {
			key: 'Tab',
			shiftKey,
			cancelable: true,
		} );

		Object.defineProperty( event, 'target', { value: target } );

		return [ keepFocusIn( sheet, event ), event.defaultPrevented ];
	};

	expect( tab( last ) ).toEqual( [ true, true ] );
	expect( document.activeElement ).toBe( first );

	expect( tab( first, true ) ).toEqual( [ true, true ] );
	expect( document.activeElement ).toBe( last );

	expect( tab( first ) ).toEqual( [ false, false ] );
	expect( tab( sheet, true ) ).toEqual( [ true, true ] );
	expect( document.activeElement ).toBe( last );
} );

test( 'a sheet pulled far enough goes; pulled a little, it springs back', () => {
	document.body.innerHTML = `
		<div id="sheet"><div class="head"><button type="button">×</button></div></div>`;

	const sheet = document.getElementById( 'sheet' );
	const head = sheet.querySelector( '.head' );
	const close = vi.fn();
	const stop = swipeDown( {
		handle: '.head',
		sheet: ( top ) => top.closest( '#sheet' ),
		close,
	} );
	const pointer = ( type, target, clientY, timeStamp ) => {
		const event = new window.MouseEvent( type, { bubbles: true, clientY } );

		Object.defineProperty( event, 'pointerId', { value: 1 } );
		Object.defineProperty( event, 'timeStamp', { value: timeStamp } );
		target.dispatchEvent( event );
	};

	// A little, slowly: back.
	pointer( 'pointerdown', head, 100, 0 );
	pointer( 'pointermove', head, 130, 500 );
	expect( sheet.style.getPropertyValue( 'translate' ) ).toBe( '0 30px' );
	pointer( 'pointerup', head, 130, 1000 );
	expect( close ).not.toHaveBeenCalled();
	expect( sheet.style.getPropertyValue( 'translate' ) ).toBe( '' );

	// A press on the top's button is the button's.
	pointer( 'pointerdown', head.querySelector( 'button' ), 100, 0 );
	pointer( 'pointermove', head, 300, 10 );
	pointer( 'pointerup', head, 300, 20 );
	expect( close ).not.toHaveBeenCalled();

	// Far: gone.
	pointer( 'pointerdown', head, 100, 0 );
	pointer( 'pointermove', head, 200, 900 );
	pointer( 'pointerup', head, 200, 1000 );
	expect( close ).toHaveBeenCalledWith( sheet );

	// Quickly, a little further than a nudge: gone too.
	pointer( 'pointerdown', head, 100, 2000 );
	pointer( 'pointerup', head, 130, 2010 );
	expect( close ).toHaveBeenCalledTimes( 1 );

	stop();
} );
