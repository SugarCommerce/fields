/**
 * A media field's upload params: what its uploads carry reaches the frame's
 * uploader before the frame opens, and an uploader made already is told too.
 */

import { beforeAll, describe, expect, test, vi } from 'vitest';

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

/**
 * A stand-in for wp.media: a frame whose uploader window keeps the params
 * it is given until it opens, as core's UploaderWindow does.
 *
 * @param {Object|null} made An uploader made already, or null.
 * @return {Object} The frame.
 */
function stubFrame( made ) {
	const frame = {
		uploader: { options: { uploader: { params: {} } }, uploader: made },
		opened: null,
		on() {},
		state() {
			return {
				get: () => ( { first: () => ( { toJSON: () => ( {} ) } ) } ),
			};
		},
		open() {
			frame.opened = { ...frame.uploader.options.uploader.params };
		},
	};

	window.wp = { media: () => frame };

	return frame;
}

/**
 * A file URL field's wrapper, with upload parameters if given.
 *
 * @param {string} params The `data-upload-params` value, if any.
 * @return {HTMLElement} The wrapper.
 */
const field = ( params ) => {
	const wrap = document.createElement( 'div' );

	wrap.className = 'field-kit__media field-kit__media--file_url';

	if ( params ) {
		wrap.dataset.uploadParams = params;
	}

	return wrap;
};

describe( "a media field's upload params", () => {
	test( 'reach the uploader before the frame opens', () => {
		const frame = stubFrame( null );

		modules.Media.open( field( '{"sugarcart_protected":"1"}' ) );

		expect( frame.opened ).toEqual( { sugarcart_protected: '1' } );
	} );

	test( 'an uploader made already is told them', () => {
		const param = vi.fn();
		const frame = stubFrame( { param } );

		modules.Media.open( field( '{"a":"b"}' ) );

		expect( param ).toHaveBeenCalledWith( { a: 'b' } );
		expect( frame.opened ).toEqual( { a: 'b' } );
	} );

	test( 'none, or something that is not JSON, leaves the uploader alone', () => {
		let frame = stubFrame( null );

		modules.Media.open( field( null ) );
		expect( frame.opened ).toEqual( {} );

		frame = stubFrame( null );
		modules.Media.open( field( '{nope' ) );
		expect( frame.opened ).toEqual( {} );
	} );
} );
