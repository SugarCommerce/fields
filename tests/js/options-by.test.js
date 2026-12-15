/**
 * A select whose options follow another field: changing that field swaps
 * the list, keeps the choice where the new list has it, keeps a typed one
 * on a creatable control, and empties it otherwise.
 */

import { beforeAll, describe, expect, test } from 'vitest';

let OptionsBy;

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

	// Stamped as this build's, as the kit's markup is.
	document.body.setAttribute(
		'data-field-kit-build',
		'sugarcommerce-fields'
	);

	await import( '../../assets/js/field-kit.js' );

	OptionsBy =
		window.SugarCommerceFields[ 'sugarcommerce-fields' ].modules.OptionsBy;
} );

/**
 * A form with a provider select and a region select that follows it.
 *
 * @param {boolean} creatable Whether the region may be typed.
 * @return {{provider: HTMLSelectElement, region: HTMLSelectElement}} The two.
 */
function form( creatable ) {
	document.body.innerHTML =
		'<form>' +
		'<select name="s[provider]"><option value="aws">AWS</option><option value="do">DO</option><option value="minio">MinIO</option></select>' +
		'<select name="s[region]" data-options-by="provider"' +
		( creatable ? ' data-creatable="true"' : '' ) +
		' data-options=\'{"aws":{"eu-west-2":"London","us-east-1":"Virginia"},"do":{"nyc3":"New York","us-east-1":"Also here"}}\'>' +
		'<option value="">Choose</option><option value="eu-west-2" selected>London</option><option value="us-east-1">Virginia</option>' +
		'</select></form>';

	OptionsBy.init( document );

	return {
		provider: document.querySelector( '[name="s[provider]"]' ),
		region: document.querySelector( '[name="s[region]"]' ),
	};
}

/**
 * The values of a select's options, in order.
 *
 * @param {HTMLSelectElement} select The select.
 * @return {string[]} The values.
 */
const values = ( select ) =>
	Array.from( select.options ).map( ( option ) => option.value );

describe( 'OptionsBy', () => {
	test( 'the list follows the other field, and a choice it still has is kept', () => {
		const { provider, region } = form( false );
		let told = 0;

		region.addEventListener( 'field-kit:refresh', () => told++ );
		region.value = 'us-east-1';
		provider.value = 'do';
		provider.dispatchEvent( new Event( 'change' ) );

		expect( values( region ) ).toEqual( [ '', 'nyc3', 'us-east-1' ] );
		expect( region.value ).toBe( 'us-east-1' );
		expect( told ).toBe( 1 );
	} );

	test( 'a choice the new list lacks is emptied, or kept as typed when creatable', () => {
		const plain = form( false );

		plain.provider.value = 'do';
		plain.provider.dispatchEvent( new Event( 'change' ) );

		expect( plain.region.value ).toBe( '' );

		const typed = form( true );

		typed.provider.value = 'minio';
		typed.provider.dispatchEvent( new Event( 'change' ) );

		expect( values( typed.region ) ).toEqual( [ '', 'eu-west-2' ] );
		expect( typed.region.value ).toBe( 'eu-west-2' );
	} );

	test( 'a button group is followed by the option chosen, not its first', () => {
		document.body.innerHTML =
			'<form>' +
			'<input type="radio" id="p1" name="s[provider]" value="aws" checked>' +
			'<input type="radio" id="p2" name="s[provider]" value="do">' +
			'<select name="s[region]" data-options-by="provider"' +
			' data-options=\'{"aws":{"eu-west-2":"London"},"do":{"nyc3":"New York"}}\'>' +
			'<option value="">Choose</option><option value="eu-west-2">London</option>' +
			'</select></form>';

		OptionsBy.init( document );

		const region = document.querySelector( 'select' );
		const second = document.getElementById( 'p2' );

		second.checked = true;
		second.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		expect( values( region ) ).toEqual( [ '', 'nyc3' ] );
	} );
} );
