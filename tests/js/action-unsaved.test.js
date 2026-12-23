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

/**
 * Wait long enough for the script's debounced work to run.
 *
 * @return {Promise} Settled after 80ms.
 */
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

describe( 'rows', () => {
	test( 'a check is dimmed while it asks, then shows its rows', async () => {
		let answer;

		asked.mockReturnValue(
			new Promise( ( resolve ) => {
				answer = resolve;
			} )
		);

		document.body.innerHTML =
			'<div class="field-kit__field"><div class="field-kit__action-wrap field-kit__check field-kit__check--success">' +
			'<div class="field-kit__action-status field-kit__check-result" aria-live="polite"><ul><li>Old</li></ul></div>' +
			'<div class="field-kit__check-foot"><button type="button" data-endpoint="https://a.test/x" data-action="check">Check</button>' +
			'<span class="spinner"></span><span class="field-kit__action-note">Checked an hour ago.</span></div></div></div>';

		modules.ActionButton.init( document.body );
		await tick();

		const check = document.querySelector( '.field-kit__check' );

		document.querySelector( 'button' ).click();

		expect( check.classList.contains( 'is-busy' ) ).toBe( true );
		expect( check.textContent ).toContain( 'Old' );

		answer( {
			success: true,
			message: 'Connected.',
			data: {
				note: 'Checked just now.',
				rows: [
					{
						tone: 'success',
						label: 'Connected',
						detail: 'Drum Hits',
					},
					{
						tone: 'error',
						label: 'Webhook',
						detail: '<b>not</b> there',
						code: 'https://shop.test/hook',
					},
				],
			},
		} );
		await tick();

		const rows = check.querySelectorAll( '.field-kit__check-row' );

		expect( check.classList.contains( 'is-busy' ) ).toBe( false );
		expect( check.classList.contains( 'field-kit__check--error' ) ).toBe(
			true
		);
		expect( check.classList.contains( 'field-kit__check--success' ) ).toBe(
			false
		);
		expect( rows ).toHaveLength( 2 );
		expect(
			rows[ 1 ].querySelector( '.field-kit__check-detail' ).innerHTML
		).toBe( '&lt;b&gt;not&lt;/b&gt; there' );
		expect(
			rows[ 1 ].querySelector( '.field-kit__check-code' ).dataset.value
		).toBe( 'https://shop.test/hook' );
		expect( check.textContent ).not.toContain( 'Old' );
		expect(
			document.querySelector( '.field-kit__action-note' ).textContent
		).toBe( 'Checked just now.' );
	} );
} );

describe( 'html', () => {
	test( 'a check shows its markup, runs a button in it, and loses it with the next answer', async () => {
		asked.mockResolvedValueOnce( {
			success: true,
			message: 'Set up.',
			data: {
				rows: [
					{ tone: 'success', label: 'Uploads', detail: 'Allowed.' },
				],
				html: '<p class="still">Still here</p>',
			},
		} );
		asked.mockResolvedValueOnce( {
			success: true,
			message: 'Fine.',
			data: {
				rows: [ { tone: 'success', label: 'All', detail: 'Fine.' } ],
			},
		} );

		document.body.innerHTML =
			'<div class="field-kit__field"><div class="field-kit__action-wrap field-kit__check field-kit__check--warning">' +
			'<div class="field-kit__action-status field-kit__check-result" aria-live="polite"><ul><li>Old</li></ul></div>' +
			'<div class="field-kit__check-foot"><button type="button" class="run" data-endpoint="https://a.test/x" data-action="check">Check</button>' +
			'<span class="spinner"></span><span class="field-kit__action-note" hidden></span></div>' +
			'<div class="field-kit__action-preview"><button type="button" class="fix" data-endpoint="https://a.test/x" data-action="fix">Fix it</button></div></div></div>';

		modules.ActionButton.init( document.body );
		await tick();

		const check = document.querySelector( '.field-kit__check' );
		const preview = check.querySelector( '.field-kit__action-preview' );

		document.querySelector( '.fix' ).click();
		await tick();

		expect( asked ).toHaveBeenCalledTimes( 1 );
		expect( JSON.parse( asked.mock.calls[ 0 ][ 0 ].body ).action ).toBe(
			'fix'
		);
		expect( check.textContent ).toContain( 'Allowed.' );
		expect( preview.hidden ).toBe( false );
		expect( preview.innerHTML ).toBe( '<p class="still">Still here</p>' );

		document.querySelector( '.run' ).click();
		await tick();

		expect( check.textContent ).toContain( 'Fine.' );
		expect( preview.hidden ).toBe( true );
		expect( preview.innerHTML ).toBe( '' );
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
		expect(
			status.classList.contains( 'field-kit__status--warning' )
		).toBe( true );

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

	test( 'the state of a tab is put on the tab, not beside the card', async () => {
		asked.mockResolvedValue( {
			success: true,
			message: 'Connected.',
			data: { status: { label: 'Ready', tone: 'success' } },
		} );

		const pill =
			'<span class="field-kit__panel-tab-status field-kit__panel-tab-status--neutral">Not checked</span>';
		const panel = ( mode ) =>
			`<div class="field-kit__panel-body" aria-labelledby="tab-${ mode }"><h3 class="field-kit__panel-heading">${ mode }${ pill }</h3>` +
			`<div class="field-kit__action-wrap"><button type="button" id="check-${ mode }" data-endpoint="https://a.test/x" data-action="check">Check</button><span class="spinner"></span><span aria-live="polite"></span></div></div>`;

		document.body.innerHTML =
			'<form><section class="field-kit__settings-card"><h2 class="field-kit__settings-card-title">Keys</h2>' +
			`<button type="button" role="tab" id="tab-test">Test${ pill }</button><button type="button" role="tab" id="tab-live">Live${ pill }</button>` +
			panel( 'test' ) +
			panel( 'live' ) +
			'</section></form>';

		modules.ActionButton.init( document.body );
		await tick();
		document.getElementById( 'check-test' ).click();
		await tick();

		expect(
			[
				...document.querySelectorAll( '.field-kit__panel-tab-status' ),
			].map( ( each ) => each.textContent )
		).toEqual( [ 'Ready', 'Not checked', 'Ready', 'Not checked' ] );
		expect(
			document.querySelector(
				'#tab-test .field-kit__panel-tab-status--success'
			)
		).not.toBeNull();
		expect(
			document.querySelector( '.field-kit__settings-card-title' )
				.textContent
		).toBe( 'Keys' );
	} );
} );
