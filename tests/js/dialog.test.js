/**
 * The dialog module: a question answered yes, no and with Escape; a box's
 * answer; the focus where nothing is lost and back where it was; and a
 * form that asks before it is sent, and is then sent with its button; a
 * page's buttons, drawn later too, that ask on a click; something said
 * with only an OK; and the questions alone, as a build takes them, linking
 * no stylesheet.
 */

import { afterEach, describe, expect, test, vi } from 'vitest';

import {
	ask,
	askBefore,
	askFor,
	askForm,
	askOnClick,
	tell,
} from '../../assets/js/dialog';

/**
 * The dialog on show.
 *
 * @return {HTMLDialogElement|null} It, or null.
 */
const open = () => document.querySelector( 'dialog.sugarcommerce-dialog' );

afterEach( () => {
	document.body.innerHTML = '';
	document.head.innerHTML = '';
} );

describe( 'ask', () => {
	test( 'yes, in the caller’s words, its stylesheet linked once', async () => {
		const answer = ask( {
			title: 'Publish it?',
			text: 'Everybody will see it.',
			accept: 'Publish',
			cancel: 'Not yet',
			className: 'myshop-ask',
		} );
		const dialog = open();

		expect( dialog.getAttribute( 'role' ) ).toBe( 'alertdialog' );
		expect( dialog.classList ).toContain( 'myshop-ask' );
		expect( dialog.querySelector( 'h2' ).textContent ).toBe(
			'Publish it?'
		);
		expect(
			document.getElementById( dialog.getAttribute( 'aria-describedby' ) )
				.textContent
		).toBe( 'Everybody will see it.' );
		expect( document.activeElement.textContent ).toBe( 'Publish' );

		dialog.querySelector( '.sugarcommerce-dialog__accept' ).click();

		expect( await answer ).toBe( true );
		expect( open() ).toBeNull();

		ask( { title: 'Again?' } );
		expect(
			document.querySelectorAll( 'link[data-sugarcommerce-dialog]' )
		).toHaveLength( 1 );
	} );

	test( 'no, and Escape is no; the focus goes back where it was', async () => {
		document.body.innerHTML = '<button id="from">Delete</button>';
		document.getElementById( 'from' ).focus();

		const first = ask( { title: 'Delete it?', danger: true } );

		// Danger: a red button, and the focus on the answer that loses nothing.
		expect(
			open().querySelector( '.sugarcommerce-dialog__accept' ).classList
		).toContain( 'is-destructive' );
		expect( document.activeElement.textContent ).toBe( 'Cancel' );

		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		expect( await first ).toBe( false );
		expect( document.activeElement.id ).toBe( 'from' );

		const second = ask( { title: 'Delete it?' } );

		open().dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'Escape',
				bubbles: true,
			} )
		);
		expect( await second ).toBe( false );
	} );
} );

describe( 'askFor', () => {
	test( 'what was typed, or null', async () => {
		const typed = askFor( {
			title: 'Rename the folder',
			label: 'Name',
			value: 'Old',
		} );
		const box = open().querySelector( 'input' );

		expect( open().getAttribute( 'role' ) ).toBe( 'dialog' );
		expect( document.activeElement ).toBe( box );
		expect(
			document.querySelector( `label[for="${ box.id }"]` ).textContent
		).toBe( 'Name' );

		box.value = 'New';
		open()
			.querySelector( 'form' )
			.dispatchEvent(
				new window.Event( 'submit', { cancelable: true } )
			);
		expect( await typed ).toBe( 'New' );

		const none = askFor( {
			title: 'Why?',
			label: 'Reason',
			multiline: true,
		} );

		expect( open().querySelector( 'textarea' ) ).not.toBeNull();
		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		expect( await none ).toBeNull();
	} );
} );

describe( 'askForm', () => {
	test( 'every box by its name, a required one holding it back, or null', async () => {
		const asked = askForm( {
			title: 'Approve the request',
			accept: 'Approve',
			fields: [
				{
					name: 'expires',
					label: 'Expires',
					type: 'date',
					description: 'Leave empty for never.',
				},
				{
					name: 'number',
					label: 'Certificate number',
					value: 'EX-1',
					required: true,
				},
				{
					name: 'kind',
					label: 'Kind',
					value: 'b',
					options: [
						{ value: 'a', label: 'A' },
						{ value: 'b', label: 'B' },
					],
				},
				{ name: 'note', label: 'Note', multiline: true },
			],
		} );
		const dialog = open();
		const date = dialog.querySelector( 'input[name="expires"]' );
		const number = dialog.querySelector( 'input[name="number"]' );

		expect( dialog.getAttribute( 'role' ) ).toBe( 'dialog' );
		expect( date.type ).toBe( 'date' );
		expect( document.activeElement ).toBe( date );
		expect(
			document.getElementById( date.getAttribute( 'aria-describedby' ) )
				.textContent
		).toBe( 'Leave empty for never.' );
		expect(
			dialog.querySelector( `label[for="${ number.id }"]` ).textContent
		).toBe( 'Certificate number' );
		expect( dialog.querySelector( 'select[name="kind"]' ).value ).toBe(
			'b'
		);
		expect(
			dialog.querySelector( 'textarea[name="note"]' )
		).not.toBeNull();

		const form = dialog.querySelector( 'form' );
		const submit = () =>
			form.dispatchEvent(
				new window.Event( 'submit', { cancelable: true } )
			);

		// Emptied, the required box keeps the dialog open.
		number.value = '';
		submit();
		expect( open() ).not.toBeNull();

		number.value = 'EX-2';
		date.value = '2027-01-31';
		submit();
		expect( await asked ).toEqual( {
			expires: '2027-01-31',
			number: 'EX-2',
			kind: 'b',
			note: '',
		} );

		const none = askForm( {
			title: 'Why?',
			fields: [ { name: 'why', label: 'Why' } ],
		} );

		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		expect( await none ).toBeNull();
	} );

	test( 'askOnClick asks for the fields and hands what was typed to onAccept', async () => {
		document.body.innerHTML = '<a class="reject" href="#x">Reject</a>';

		const link = document.querySelector( 'a' );
		const typed = [];

		link.addEventListener( 'click', ( event ) => event.preventDefault() );
		askOnClick( document, '.reject', () => ( {
			title: 'Reject it?',
			fields: [ { name: 'note', label: 'Why', required: true } ],
			onAccept: ( element, values ) => typed.push( values ),
		} ) );

		link.click();
		open().querySelector( 'input[name="note"]' ).value =
			'Expired certificate';
		open()
			.querySelector( 'form' )
			.dispatchEvent(
				new window.Event( 'submit', { cancelable: true } )
			);
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

		expect( typed ).toEqual( [ { note: 'Expired certificate' } ] );
	} );
} );

describe( 'askBefore', () => {
	test( 'a form waits for yes, then goes with its button; no keeps it', async () => {
		document.body.innerHTML =
			'<form><button name="device" value="7">Disconnect</button></form>';

		const form = document.querySelector( 'form' );
		const sent = [];

		askBefore( form, { title: 'Disconnect it?', danger: true } );

		// Heard after the form's own listeners: what the browser would send.
		const record = ( event ) => {
			if ( ! event.defaultPrevented ) {
				sent.push( event.submitter?.value );
			}

			event.preventDefault();
		};

		document.addEventListener( 'submit', record );

		form.requestSubmit( form.querySelector( 'button' ) );
		await Promise.resolve();
		expect( sent ).toEqual( [] );
		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		expect( sent ).toEqual( [] );

		form.requestSubmit( form.querySelector( 'button' ) );
		open().querySelector( '.sugarcommerce-dialog__accept' ).click();
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		expect( sent ).toEqual( [ '7' ] );
		document.removeEventListener( 'submit', record );
	} );

	test( 'a question of null lets it go without asking', () => {
		document.body.innerHTML = '<a href="#gone">Go</a>';

		const link = document.querySelector( 'a' );
		let went = false;

		link.addEventListener( 'click', ( event ) => {
			went = ! event.defaultPrevented;
			event.preventDefault();
		} );
		askBefore( link, () => null );
		link.click();

		expect( went ).toBe( true );
		expect( open() ).toBeNull();
	} );
} );

describe( 'askOnClick', () => {
	test( 'a button drawn later asks; yes lets the click through, once', async () => {
		const ran = [];

		document.body.innerHTML = '<div id="list"></div>';

		const list = document.getElementById( 'list' );

		// The page's own handler, which must only hear a click after yes.
		list.addEventListener( 'click', ( event ) => {
			if ( event.target.closest( '.delete' ) ) {
				ran.push( event.target.dataset.id );
			}
		} );

		const stop = askOnClick( list, '.delete', ( button ) =>
			button.dataset.ask
				? { title: button.dataset.ask, accept: 'Delete', danger: true }
				: null
		);

		list.innerHTML =
			'<button class="delete" data-id="1" data-ask="Delete Loops?">Delete</button>' +
			'<button class="delete" data-id="2">Delete</button>';

		const [ first, second ] = list.querySelectorAll( 'button' );

		first.click();
		expect( ran ).toEqual( [] );
		expect( open().querySelector( 'h2' ).textContent ).toBe(
			'Delete Loops?'
		);
		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		expect( ran ).toEqual( [] );

		first.click();
		open().querySelector( '.sugarcommerce-dialog__accept' ).click();
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		expect( ran ).toEqual( [ '1' ] );

		// No question: straight through.
		second.click();
		expect( ran ).toEqual( [ '1', '2' ] );
		expect( open() ).toBeNull();

		stop();
		first.click();
		expect( ran ).toEqual( [ '1', '2', '1' ] );
	} );
} );

describe( 'onAccept', () => {
	test( 'yes changes the link before it goes; no leaves it as it was', async () => {
		document.body.innerHTML = '<a href="/refund?id=5">Refund</a>';

		const link = document.querySelector( 'a' );
		const went = [];

		document.addEventListener( 'click', ( event ) => {
			if ( event.target === link ) {
				went.push( link.getAttribute( 'href' ) );
				event.preventDefault();
			}
		} );

		const stop = askOnClick( document, 'a', () => ( {
			title: 'Refund it?',
			onAccept: ( element ) => {
				element.href += '&confirmed=1';
			},
		} ) );

		link.click();
		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		expect( link.getAttribute( 'href' ) ).toBe( '/refund?id=5' );
		expect( went ).toEqual( [] );

		link.click();
		open().querySelector( '.sugarcommerce-dialog__accept' ).click();
		await new Promise( ( resolve ) => setTimeout( resolve, 0 ) );
		expect( went ).toEqual( [
			'http://localhost:3000/refund?id=5&confirmed=1',
		] );
		stop();
	} );
} );

describe( 'tell', () => {
	test( 'one button, OK or Escape closes it; the focus goes back', async () => {
		document.body.innerHTML = '<button id="from">Save</button>';
		document.getElementById( 'from' ).focus();

		const first = tell( {
			title: 'It could not be saved.',
			text: 'Try again.',
			danger: true,
		} );

		expect( open().getAttribute( 'role' ) ).toBe( 'alertdialog' );
		expect(
			open().querySelector( '.sugarcommerce-dialog__cancel' )
		).toBeNull();
		expect(
			open().querySelector( '.sugarcommerce-dialog__accept' ).classList
		).toContain( 'button-primary' );
		expect( document.activeElement.textContent ).toBe( 'OK' );

		open().querySelector( '.sugarcommerce-dialog__accept' ).click();
		expect( await first ).toBeUndefined();
		expect( open() ).toBeNull();
		expect( document.activeElement.id ).toBe( 'from' );

		const second = tell( { title: 'Gone.', accept: 'Close' } );

		expect( document.activeElement.textContent ).toBe( 'Close' );
		open().dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'Escape',
				bubbles: true,
			} )
		);
		expect( await second ).toBeUndefined();
		expect( open() ).toBeNull();
	} );
} );

describe( 'the questions alone', () => {
	test( 'link no stylesheet, unless given one', async () => {
		vi.resetModules();

		const core = await import( '../../assets/js/dialog/ask.js' );
		const answer = core.ask( { title: 'Built in?' } );

		expect( document.querySelector( 'link' ) ).toBeNull();
		open().querySelector( '.sugarcommerce-dialog__cancel' ).click();
		expect( await answer ).toBe( false );

		core.linkStylesheet( 'https://a.test/dialog.css' );
		core.ask( { title: 'Now?' } );
		expect(
			document.querySelector( 'link[data-sugarcommerce-dialog]' ).href
		).toBe( 'https://a.test/dialog.css' );
	} );
} );
