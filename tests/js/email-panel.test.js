/**
 * An email's card as it is edited: the recipient pill follows its Send to
 * box, and a part follows another part of its own card, not another
 * card's part of the same name.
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
	document.body.innerHTML = '';
} );

/**
 * A card, as EmailEditorType draws one, with a Send to box and a
 * frequency the day follows.
 *
 * @param {string} name      The setting.
 * @param {string} frequency What it goes as.
 * @param {string} recipient What its Send to box holds.
 * @return {string} Markup.
 */
function card( name, frequency, recipient = '' ) {
	return `<div class="privacy-settings-accordion field-kit__email" id="${ name }">
		<h4 class="privacy-settings-accordion-heading"><button class="privacy-settings-accordion-trigger" type="button"><span class="title">
			<span class="field-kit__email-heading"><span class="field-kit__email-name">Summary</span>
			<span class="field-kit__email-to field-kit__email-to--site" data-to-field="recipient" data-label="To you" data-kind="site" data-spoken="An %s"><svg class="field-kit__email-to-icon field-kit__email-to-icon--kind" aria-hidden="true"></svg><svg class="field-kit__email-to-icon field-kit__email-to-icon--address" aria-hidden="true"></svg><span class="field-kit__email-to-text">To you</span></span>
		</span></span></button></h4>
		<div class="field-kit__accordion-panel">
			<div class="field-kit__field" data-field-key="frequency"><select name="s[${ name }][frequency]"><option value="weekly"${
				'weekly' === frequency ? ' selected' : ''
			}>weekly</option><option value="monthly"${
				'monthly' === frequency ? ' selected' : ''
			}>monthly</option></select></div>
			<div class="field-kit__field" data-field-key="day" data-conditions='[{"field":"frequency","operator":"=","value":"weekly"}]'><select name="s[${ name }][day]"><option value="1">Monday</option></select></div>
			<div class="field-kit__field" data-field-key="recipient"><input type="text" name="s[${ name }][recipient]" value="${ recipient }"></div>
		</div>
	</div>`;
}

/**
 * Type into a card's Send to box.
 *
 * @param {Element} panel The card.
 * @param {string}  value What is typed.
 */
function type( panel, value ) {
	const input = panel.querySelector( '[name$="[recipient]"]' );

	input.value = value;
	input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
}

describe( 'the recipient pill', () => {
	test( 'is the address typed, read out whole, and back to its kind when emptied', () => {
		document.body.innerHTML = `<form>${ card( 'a', 'weekly' ) }</form>`;
		modules.EmailPanel.init( document.body );

		const panel = document.getElementById( 'a' );
		const pill = panel.querySelector( '.field-kit__email-to' );

		type( panel, '  ops@example.test ' );

		expect(
			pill.classList.contains( 'field-kit__email-to--address' )
		).toBe( true );
		expect( pill.classList.contains( 'field-kit__email-to--site' ) ).toBe(
			false
		);
		expect( pill.getAttribute( 'title' ) ).toBe( 'ops@example.test' );
		expect(
			pill.querySelector( '.field-kit__email-to-text' ).textContent
		).toBe( 'ops@example.test' );
		expect(
			pill
				.querySelector( '.field-kit__email-to-text' )
				.getAttribute( 'aria-hidden' )
		).toBe( 'true' );
		expect( pill.querySelector( '.screen-reader-text' ).textContent ).toBe(
			'An ops@example.test'
		);

		type( panel, '' );

		expect(
			pill.classList.contains( 'field-kit__email-to--address' )
		).toBe( false );
		expect( pill.classList.contains( 'field-kit__email-to--site' ) ).toBe(
			true
		);
		expect( pill.hasAttribute( 'title' ) ).toBe( false );
		expect( pill.querySelector( '.screen-reader-text' ) ).toBe( null );
		expect(
			pill.querySelector( '.field-kit__email-to-text' ).textContent
		).toBe( 'To you' );
		expect(
			pill
				.querySelector( '.field-kit__email-to-text' )
				.hasAttribute( 'aria-hidden' )
		).toBe( false );
	} );
} );

describe( 'a part of an email card', () => {
	test( 'follows its own card, not another card’s part of the same name', () => {
		document.body.innerHTML = `<form>${ card( 'a', 'monthly' ) }${ card(
			'b',
			'weekly'
		) }</form>`;
		modules.Conditions.init( document.querySelector( 'form' ) );

		const day = ( id ) =>
			document.querySelector( `#${ id } [data-field-key="day"]` );

		expect( day( 'a' ).hidden ).toBe( true );
		expect( day( 'b' ).hidden ).toBe( false );

		const select = document.querySelector( '[name="s[a][frequency]"]' );

		select.value = 'weekly';
		select.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		expect( day( 'a' ).hidden ).toBe( false );
	} );
} );
