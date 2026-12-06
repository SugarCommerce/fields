/**
 * A field whose words follow another field: its label, placeholder and
 * description change with that field, and a value with no words of its
 * own gets the ones it was drawn with.
 */

import { beforeAll, describe, expect, test } from 'vitest';

let WordsBy;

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

	WordsBy =
		window.SugarCommerceFields[ 'sugarcommerce-fields' ].modules.WordsBy;
} );

/**
 * A form with a provider select and a key box that follows it.
 *
 * @return {Object} Its parts.
 */
function form() {
	const words = {
		field: 'provider',
		label: { aws: 'Access key ID', b2: 'Key ID', do: 'Access key' },
		placeholder: { aws: 'AKIA…', b2: 'K005…', do: '' },
		description: { aws: '', b2: 'Shown once.', do: '' },
	};

	document.body.innerHTML =
		'<form>' +
		'<select name="s[provider]"><option value="aws">AWS</option><option value="b2">B2</option><option value="do">DO</option><option value="other">Other</option></select>' +
		'<div class="field-kit__field" data-words-by=\'' +
		JSON.stringify( words ) +
		'\'><label for="key">Access key ID<span class="req">*</span></label>' +
		'<input id="key" name="s[key]" placeholder="AKIA…"></div></form>';

	WordsBy.init( document );

	return {
		provider: document.querySelector( 'select' ),
		label: document.querySelector( 'label' ),
		box: document.querySelector( 'input' ),
		wrap: document.querySelector( '.field-kit__field' ),
	};
}

const choose = ( select, value ) => {
	select.value = value;
	select.dispatchEvent( new Event( 'change' ) );
};

describe( 'WordsBy', () => {
	test( 'the label, placeholder and description follow the other field', () => {
		const { provider, label, box, wrap } = form();

		choose( provider, 'b2' );

		expect( label.firstChild.nodeValue ).toBe( 'Key ID' );
		expect( label.querySelector( '.req' ) ).not.toBeNull();
		expect( box.getAttribute( 'placeholder' ) ).toBe( 'K005…' );

		const help = wrap.querySelector( 'p.description' );

		expect( help.textContent ).toBe( 'Shown once.' );
		expect( help.hidden ).toBe( false );
		expect( box.getAttribute( 'aria-describedby' ) ).toBe(
			'key__description'
		);

		choose( provider, 'do' );

		expect( label.firstChild.nodeValue ).toBe( 'Access key' );
		expect( box.hasAttribute( 'placeholder' ) ).toBe( false );
		expect( help.hidden ).toBe( true );
	} );

	test( 'a value with no words of its own gets the ones drawn', () => {
		const { provider, label, box } = form();

		choose( provider, 'b2' );
		choose( provider, 'other' );

		expect( label.firstChild.nodeValue ).toBe( 'Access key ID' );
		expect( box.getAttribute( 'placeholder' ) ).toBe( 'AKIA…' );
	} );
} );
