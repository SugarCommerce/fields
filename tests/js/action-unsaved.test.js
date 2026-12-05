/**
 * An action button that checks what is saved: it says its `unsaved`
 * message instead of running while its card holds unsaved changes, runs
 * once they are put back, and a handler's `data.status` reaches the pill
 * beside the card's title.
 */

import { afterEach, beforeAll, describe, expect, test, vi } from 'vitest';

const asked = vi.fn();

vi.mock( '@wordpress/api-fetch', () => ( {
	default: ( options ) => asked( options ),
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
	asked.mockReset();
} );

const tick = () => new Promise( ( resolve ) => setTimeout( resolve, 80 ) );

/**
 * A card with a key box and a check button.
 *
 * @return {Object} Its parts.
 */
async function card() {
	document.body.innerHTML =
		'<form><section class="field-kit__settings-card"><header class="field-kit__settings-card-header">' +
		'<h2 class="field-kit__settings-card-title">Test keys<span class="field-kit__settings-card-status field-kit__settings-card-status--neutral">Not checked</span></h2></header>' +
		'<div class="field-kit__field"><input name="s[key]" value="saved"></div>' +
		'<div class="field-kit__field"><div class="field-kit__action-wrap"><button type="button" data-endpoint="https://a.test/wp-json/x/action" data-action="check" data-unsaved="Save first.">Check</button>' +
		'<span class="spinner"></span><span class="field-kit__action-status field-kit__status--success" aria-live="polite">Connected before.</span><span class="field-kit__action-note">Checked 5 minutes ago.</span></div></div>' +
		'</section></form>';

	modules.ActionButton.init( document.body );
	await tick();

	return {
		input: document.querySelector( 'input' ),
		button: document.querySelector( 'button' ),
		status: document.querySelector( '[aria-live]' ),
		pill: document.querySelector( '.field-kit__settings-card-status' ),
		note: document.querySelector( '.field-kit__action-note' ),
	};
}

describe( 'result', () => {
	test( 'a softer tone, and no note left from last time', async () => {
		asked.mockResolvedValue( {
			success: false,
			message: 'Connected, but the webhook is not there.',
			data: { tone: 'warning' },
		} );
		const { button, status, note } = await card();

		button.click();
		await tick();

		expect( status.textContent ).toBe(
			'Connected, but the webhook is not there.'
		);
		expect(
			status.classList.contains( 'field-kit__status--warning' )
		).toBe( true );
		expect(
			status.classList.contains( 'field-kit__status--success' )
		).toBe( false );
		expect( note.hidden ).toBe( true );
	} );
} );

describe( 'unsaved', () => {
	test( 'says it instead of asking, until the card is put back', async () => {
		asked.mockResolvedValue( {
			success: true,
			message: 'Connected.',
			data: {
				status: { label: 'Connected', tone: 'success' },
				note: 'Checked just now.',
			},
		} );
		const { input, button, status, pill, note } = await card();

		input.value = 'typed';
		button.click();
		await tick();

		expect( asked ).not.toHaveBeenCalled();
		expect( status.textContent ).toBe( 'Save first.' );
		expect( status.classList.contains( 'field-kit__status--error' ) ).toBe(
			true
		);

		input.value = 'saved';
		button.click();
		await tick();

		expect( asked ).toHaveBeenCalledTimes( 1 );
		expect( status.textContent ).toBe( 'Connected.' );
		expect( note.textContent ).toBe( 'Checked just now.' );
		expect( note.hidden ).toBe( false );
		expect( pill.textContent ).toBe( 'Connected' );
		expect(
			pill.classList.contains(
				'field-kit__settings-card-status--success'
			)
		).toBe( true );
	} );
} );
