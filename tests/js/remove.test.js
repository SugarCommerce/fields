/**
 * Removing a repeater row -- asked first when it has something behind it,
 * undone from the notice that says it went -- and rows moved between
 * lists that trade them (`connect`).
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

vi.mock( '@wordpress/api-fetch', () => ( {
	default: () => Promise.resolve( {} ),
} ) );

let modules;

beforeAll( async () => {
	Object.defineProperty( document, 'currentScript', {
		value: { id: 'sugarcommerce-fields-js' },
		configurable: true,
	} );
	window.SugarCommerceFields = {
		'sugarcommerce-fields': {
			restUrl: 'https://a.test/wp-json/sugarcommerce-fields/v1/',
			restNonce: 'n',
			i18n: {},
			icons: {},
		},
	};

	document.body.setAttribute(
		'data-field-kit-build',
		'sugarcommerce-fields'
	);

	await import( '../../assets/js/field-kit.js' );

	modules = window.SugarCommerceFields[ 'sugarcommerce-fields' ].modules;
} );

afterEach( () => {
	modules.Snackbar.dismiss();
	document.body.innerHTML = '';
	vi.useRealTimers();
} );

/**
 * A field row, as the renderer draws a closed one.
 *
 * @param {string} base  The list's input name.
 * @param {number} index Its place.
 * @param {string} label Its label.
 * @param {string} fact  Its data-remove-confirm, or ''.
 * @return {string} Markup.
 */
function field( base, index, label, fact ) {
	return (
		`<li class="field-kit__repeater-row field-kit__repeater-row--collapsible is-closed" data-index="${ index }"${
			fact ? ` data-remove-confirm="${ fact }"` : ''
		}>` +
		'<div class="field-kit__repeater-header">' +
		`<span class="field-kit__repeater-title">${ label }</span>` +
		'<span class="field-kit__repeater-actions">' +
		'<button type="button" class="field-kit__drag-handle field-kit__repeater-handle"></button>' +
		'<button type="button" class="field-kit__repeater-remove" data-action="remove"></button>' +
		'</span>' +
		'<button type="button" class="field-kit__repeater-toggle" aria-expanded="false"></button>' +
		'</div>' +
		'<div class="field-kit__repeater-fields">' +
		`<input type="hidden" name="${ base }[${ index }][key]" value="${ label.toLowerCase() }">` +
		`<input type="text" name="${ base }[${ index }][label]" value="${ label }">` +
		'</div></li>'
	);
}

/**
 * A list of groups, each holding its fields in a list they trade.
 *
 * @param {Array} groups `[ name, [ [ label, fact ], … ] ]`.
 * @return {Element} The outer repeater.
 */
function draw( groups ) {
	const base = 'opts[spec_groups]';
	const rows = groups
		.map( ( [ name, fields ], g ) => {
			const inner = `${ base }[${ g }][fields]`;

			return (
				`<li class="field-kit__repeater-row field-kit__repeater-row--collapsible" data-index="${ g }">` +
				'<div class="field-kit__repeater-header">' +
				`<span class="field-kit__repeater-title">${ name }</span>` +
				'<span class="field-kit__repeater-actions">' +
				'<button type="button" class="field-kit__drag-handle field-kit__repeater-handle"></button>' +
				'<button type="button" class="field-kit__repeater-remove" data-action="remove"></button>' +
				'</span>' +
				'<button type="button" class="field-kit__repeater-toggle" aria-expanded="true"></button>' +
				'</div>' +
				'<div class="field-kit__repeater-fields">' +
				`<input type="text" name="${ base }[${ g }][name]" value="${ name }">` +
				`<div class="field-kit__repeater field-kit__repeater--collapsible" data-field-name="${ inner }" data-remove-question="Delete the field?" data-remove-note="Their values stay.">` +
				'<ol class="field-kit__repeater-rows" data-connect="spec_fields">' +
				fields
					.map( ( [ label, fact ], f ) =>
						field( inner, f, label, fact )
					)
					.join( '' ) +
				'</ol>' +
				'<p class="field-kit__repeater-empty" hidden>None.</p>' +
				'<span class="field-kit__repeater-status" aria-live="polite"></span>' +
				'</div></div></li>'
			);
		} )
		.join( '' );

	document.body.innerHTML =
		`<form><div class="field-kit__repeater field-kit__repeater--collapsible" data-field-name="${ base }" data-remove-question="Delete the group and its fields?">` +
		`<ol class="field-kit__repeater-rows">${ rows }</ol>` +
		'<p class="field-kit__repeater-empty" hidden>None.</p>' +
		'<span class="field-kit__repeater-status" aria-live="polite"></span>' +
		'</div></form>';

	modules.init( document.body );

	return document.querySelector( '.field-kit__repeater' );
}

/**
 * The titles of a list's rows, in order.
 *
 * @param {Element} list The list.
 * @return {string[]} The titles.
 */
const labels = ( list ) =>
	Array.from( list.children ).map(
		( row ) => row.querySelector( '.field-kit__repeater-title' ).textContent
	);

/**
 * The connected lists of rows on the page.
 *
 * @return {Element[]} The lists.
 */
const lists = () =>
	Array.from( document.querySelectorAll( 'ol[data-connect="spec_fields"]' ) );

/**
 * A row's own remove button, not one of a row inside it.
 *
 * @param {Element} row The row.
 * @return {Element|null} The button.
 */
const bin = ( row ) =>
	row.querySelector(
		':scope > .field-kit__repeater-header .field-kit__repeater-remove'
	);

describe( 'removing a row', () => {
	test( 'one with nothing behind it goes at once, and Undo puts it back where it was', () => {
		draw( [
			[
				'Music',
				[
					[ 'Format', '' ],
					[ 'Tempo', '' ],
					[ 'Keys', '' ],
				],
			],
		] );

		const list = lists()[ 0 ];

		bin( list.children[ 1 ] ).click();

		expect( labels( list ) ).toEqual( [ 'Format', 'Keys' ] );
		expect(
			document.querySelector( '.field-kit__repeater-confirm' )
		).toBeNull();

		const snackbar = document.querySelector( '.field-kit__snackbar' );

		expect( snackbar.textContent ).toContain( 'Tempo deleted.' );

		// Renumbered, so what is posted has no gap.
		expect(
			list.children[ 1 ].querySelector( '[name$="[label]"]' ).name
		).toBe( 'opts[spec_groups][0][fields][1][label]' );

		snackbar.querySelector( '.field-kit__snackbar-action' ).click();

		expect( labels( list ) ).toEqual( [ 'Format', 'Tempo', 'Keys' ] );
		expect(
			list.children[ 1 ].querySelector( '[name$="[label]"]' ).name
		).toBe( 'opts[spec_groups][0][fields][1][label]' );
		expect( document.querySelector( '.field-kit__snackbar' ) ).toBeNull();
	} );

	test( 'the notice goes after ten seconds, and the row with it', () => {
		vi.useFakeTimers();
		draw( [ [ 'Music', [ [ 'Format', '' ] ] ] ] );

		bin( lists()[ 0 ].children[ 0 ] ).click();

		expect(
			document.querySelector( '.field-kit__snackbar' )
		).not.toBeNull();

		vi.advanceTimersByTime( 9900 );
		expect(
			document.querySelector( '.field-kit__snackbar' )
		).not.toBeNull();

		vi.advanceTimersByTime( 200 );
		expect( document.querySelector( '.field-kit__snackbar' ) ).toBeNull();
		expect( lists()[ 0 ].children ).toHaveLength( 0 );
	} );

	test( 'one with something behind it asks first, saying what', () => {
		draw( [
			[
				'Music',
				[
					[ 'Format', '' ],
					[ 'Keys', '27 products have a value for Keys.' ],
				],
			],
		] );

		const list = lists()[ 0 ];
		const keys = list.children[ 1 ];

		bin( keys ).click();

		const bar = keys.querySelector(
			':scope > .field-kit__repeater-confirm'
		);

		expect( bar ).not.toBeNull();
		expect( bar.getAttribute( 'role' ) ).toBe( 'alertdialog' );
		expect( bar.textContent ).toContain(
			'27 products have a value for Keys.'
		);
		expect( bar.textContent ).toContain( 'Delete the field?' );
		expect( bar.textContent ).toContain( 'Their values stay.' );
		expect( labels( list ) ).toEqual( [ 'Format', 'Keys' ] );
		expect( document.activeElement.textContent ).toBe( 'Cancel' );

		// Cancel leaves it.
		bar.querySelector( '.field-kit__repeater-confirm-cancel' ).click();

		expect(
			keys.querySelector( '.field-kit__repeater-confirm' )
		).toBeNull();
		expect( labels( list ) ).toEqual( [ 'Format', 'Keys' ] );

		// Escape is Cancel too.
		bin( keys ).click();
		keys.querySelector( '.field-kit__repeater-confirm' ).dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'Escape',
				bubbles: true,
			} )
		);
		expect( labels( list ) ).toEqual( [ 'Format', 'Keys' ] );

		// Delete takes it, with Undo.
		bin( keys ).click();
		keys.querySelector( '.field-kit__repeater-confirm-delete' ).click();

		expect( labels( list ) ).toEqual( [ 'Format' ] );

		document.querySelector( '.field-kit__snackbar-action' ).click();

		expect( labels( list ) ).toEqual( [ 'Format', 'Keys' ] );
		expect(
			keys.querySelector( '.field-kit__repeater-confirm' )
		).toBeNull();
	} );

	test( 'a group says what each of its fields has behind it', () => {
		const wrap = draw( [
			[
				'Music',
				[
					[ 'Format', '30 products have a value for Format.' ],
					[ 'Tempo', '' ],
					[ 'Keys', '27 products have a value for Keys.' ],
				],
			],
			[ 'Themes', [ [ 'Version', '' ] ] ],
		] );

		const groups = wrap.querySelector( ':scope > ol' );

		bin( groups.children[ 0 ] ).click();

		const bar = groups.children[ 0 ].querySelector(
			':scope > .field-kit__repeater-confirm'
		);
		const facts = Array.from( bar.querySelectorAll( 'li' ) ).map(
			( item ) => item.textContent
		);

		expect( facts ).toEqual( [
			'30 products have a value for Format.',
			'27 products have a value for Keys.',
		] );
		expect( bar.textContent ).toContain(
			'Delete the group and its fields?'
		);

		// A group with nothing behind it goes at once.
		bin( groups.children[ 1 ] ).click();

		expect( labels( groups ) ).toEqual( [ 'Music' ] );
	} );
} );

describe( 'rows moved between lists', () => {
	test( 'the arrow keys past the end carry a field into the next group, renamed', () => {
		draw( [
			[
				'Music',
				[
					[ 'Format', '' ],
					[ 'Tempo', '' ],
				],
			],
			[ 'Themes', [ [ 'Version', '' ] ] ],
		] );

		const [ music, themes ] = lists();
		const tempo = music.children[ 1 ];

		tempo.querySelector( '.field-kit__drag-handle' ).dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'ArrowDown',
				bubbles: true,
			} )
		);

		expect( labels( music ) ).toEqual( [ 'Format' ] );
		expect( labels( themes ) ).toEqual( [ 'Tempo', 'Version' ] );
		expect( tempo.querySelector( '[name$="[label]"]' ).name ).toBe(
			'opts[spec_groups][1][fields][0][label]'
		);
		expect(
			themes.children[ 1 ].querySelector( '[name$="[label]"]' ).name
		).toBe( 'opts[spec_groups][1][fields][1][label]' );

		// And back up, to the end of the group before.
		tempo.querySelector( '.field-kit__drag-handle' ).dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'ArrowUp',
				bubbles: true,
			} )
		);

		expect( labels( music ) ).toEqual( [ 'Format', 'Tempo' ] );
		expect( tempo.querySelector( '[name$="[key]"]' ).name ).toBe(
			'opts[spec_groups][0][fields][1][key]'
		);
	} );

	test( 'a drag onto another group takes the field there; groups do not take each other', () => {
		draw( [
			[
				'Music',
				[
					[ 'Format', '' ],
					[ 'Tempo', '' ],
				],
			],
			[ 'Themes', [] ],
		] );

		const [ music, themes ] = lists();
		const tempo = music.children[ 1 ];
		const groups = document.querySelector( '.field-kit__repeater > ol' );
		const transfer = { effectAllowed: '' };
		const drag = ( target, type ) => {
			const event = new window.Event( type, {
				bubbles: true,
				cancelable: true,
			} );

			event.dataTransfer = transfer;
			event.clientY = 0;
			target.dispatchEvent( event );

			return event;
		};

		drag( tempo, 'dragstart' );

		// Over the empty group's heading.
		const over = drag(
			groups.children[ 1 ].querySelector( '.field-kit__repeater-title' ),
			'dragover'
		);

		expect( over.defaultPrevented ).toBe( true );
		expect( labels( themes ) ).toEqual( [ 'Tempo' ] );

		drag( tempo, 'dragend' );

		expect( labels( music ) ).toEqual( [ 'Format' ] );
		expect( tempo.querySelector( '[name$="[label]"]' ).name ).toBe(
			'opts[spec_groups][1][fields][0][label]'
		);
		expect( tempo.classList.contains( 'is-dragging' ) ).toBe( false );
		expect( modules.Reorder.carried ).toBeNull();

		// A group dragged over another group's fields stays a group.
		const music2 = groups.children[ 0 ];

		drag( music2, 'dragstart' );
		drag( tempo, 'dragover' );
		drag( music2, 'dragend' );

		expect( music2.parentNode ).toBe( groups );
		expect( labels( themes ) ).toEqual( [ 'Tempo' ] );
	} );
} );
