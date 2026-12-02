/**
 * An image field's sizes: choosing one over the picture redraws the picture
 * at its height, and the radio it is chosen with is what the form posts.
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

// As ImageType draws a logo with three sizes, Large chosen.
const FIELD = `<form><div class="field-kit__media field-kit__media--image" data-replace-label="Replace" data-choose-label="Choose">
	<div class="field-kit__media-stage" style="--field-kit-media-height:72px">
		<div class="field-kit__media-preview"><img src="logo.png" alt=""></div>
		<fieldset class="field-kit__media-sizes"><legend class="screen-reader-text">Logo size</legend>
			<label class="field-kit__media-size"><input class="field-kit__media-size-input" type="radio" name="opts[logo_height]" value="small" data-height="32"><span>Small</span></label>
			<label class="field-kit__media-size"><input class="field-kit__media-size-input" type="radio" name="opts[logo_height]" value="medium" data-height="48"><span>Medium</span></label>
			<label class="field-kit__media-size"><input class="field-kit__media-size-input" type="radio" name="opts[logo_height]" value="large" data-height="72" checked><span>Large</span></label>
		</fieldset>
	</div>
	<input class="field-kit__media-value" type="hidden" name="opts[logo]" value="7">
	<p class="field-kit__media-actions"><button type="button" class="button field-kit__media-choose"><span class="field-kit__media-choose-label">Replace</span></button> <button type="button" class="button field-kit__media-clear">Remove</button></p>
</div></form>`;

describe( "an image field's sizes", () => {
	test( 'choosing a size redraws the picture at its height, and the form posts it', () => {
		document.body.innerHTML = FIELD;
		modules.Media.init( document.body );

		const stage = document.querySelector( '.field-kit__media-stage' );
		const small = document.querySelector( 'input[value="small"]' );

		// Clicking the size's words, as a pointer or a tap does.
		small.closest( 'label' ).click();

		expect( small.checked ).toBe( true );
		expect(
			stage.style.getPropertyValue( '--field-kit-media-height' )
		).toBe( '32px' );
		expect(
			new FormData( document.querySelector( 'form' ) ).get(
				'opts[logo_height]'
			)
		).toBe( 'small' );
	} );

	test( 'a size chosen from the keyboard does the same', () => {
		document.body.innerHTML = FIELD;
		modules.Media.init( document.body );

		const medium = document.querySelector( 'input[value="medium"]' );

		// What the arrow keys do in a radio group: check it, then say so.
		medium.checked = true;
		medium.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		expect(
			document
				.querySelector( '.field-kit__media-stage' )
				.style.getPropertyValue( '--field-kit-media-height' )
		).toBe( '48px' );
	} );

	test( 'a picture chosen after is drawn in the same frame, at the same height', () => {
		document.body.innerHTML = FIELD;
		modules.Media.init( document.body );

		const wrap = document.querySelector( '.field-kit__media' );

		modules.Media.apply( wrap, {
			id: 9,
			alt: 'New',
			sizes: { medium: { url: 'new.png' } },
		} );

		const stage = document.querySelector( '.field-kit__media-stage' );

		expect( stage.querySelector( 'img' ).getAttribute( 'src' ) ).toBe(
			'new.png'
		);
		expect( stage.querySelector( '.field-kit__media-sizes' ) ).not.toBe(
			null
		);
		expect(
			stage.style.getPropertyValue( '--field-kit-media-height' )
		).toBe( '72px' );
	} );
} );
