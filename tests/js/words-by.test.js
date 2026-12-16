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
 * @param {string} chosen The provider chosen when the form loads.
 * @return {Object} Its parts.
 */
function form( chosen = 'aws' ) {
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

	document.querySelector( 'select' ).value = chosen;

	WordsBy.init( document );

	return {
		provider: document.querySelector( 'select' ),
		label: document.querySelector( 'label' ),
		box: document.querySelector( 'input' ),
		wrap: document.querySelector( '.field-kit__field' ),
	};
}

/**
 * Choose an option as a person would: set it, then say so.
 *
 * @param {HTMLSelectElement} select The select.
 * @param {string}            value  The option's value.
 */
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

	test( 'the value held when the form loads has its words at once', () => {
		const { label, box, wrap } = form( 'do' );

		expect( label.firstChild.nodeValue ).toBe( 'Access key' );
		expect( box.hasAttribute( 'placeholder' ) ).toBe( false );
		expect( wrap.querySelector( 'p.description' ) ).toBeNull();

		const b2 = form( 'b2' );

		expect( b2.box.getAttribute( 'placeholder' ) ).toBe( 'K005…' );
		expect( b2.wrap.querySelector( 'p.description' ).textContent ).toBe(
			'Shown once.'
		);
	} );

	test( 'each repeater row follows its own row', () => {
		const words = {
			field: 'currency',
			placeholder: { GBP: '20-20-15', EUR: '' },
		};
		const row = ( index ) =>
			'<div class="field-kit__repeater-row">' +
			`<select name="s[accounts][${ index }][currency]"><option value="GBP">GBP</option><option value="EUR">EUR</option></select>` +
			`<div class="field-kit__field" data-words-by='${ JSON.stringify(
				words
			) }'><label for="code${ index }">Sort code</label>` +
			`<input id="code${ index }" name="s[accounts][${ index }][code]" placeholder="20-20-15"></div></div>`;

		document.body.innerHTML = '<form>' + row( 0 ) + row( 1 ) + '</form>';
		document.querySelectorAll( 'select' )[ 1 ].value = 'EUR';

		WordsBy.init( document );

		const [ pound, euro ] = document.querySelectorAll( 'input' );

		expect( pound.getAttribute( 'placeholder' ) ).toBe( '20-20-15' );
		expect( euro.hasAttribute( 'placeholder' ) ).toBe( false );
	} );

	test( 'a value the map does not name gets its "*" words when it has some', () => {
		const words = {
			field: 'country',
			label: { '*': 'Postcode', US: 'ZIP code' },
			placeholder: { '*': 'Postcode', US: 'ZIP code' },
		};

		document.body.innerHTML =
			'<form><select name="s[country]"><option value="GB">GB</option><option value="US">US</option><option value="FR">FR</option></select>' +
			`<div class="field-kit__field" data-words-by='${ JSON.stringify(
				words
			) }'><label for="pc">ZIP code</label><input id="pc" name="s[pc]" placeholder="ZIP code"></div></form>`;

		const country = document.querySelector( 'select' );

		country.value = 'US';
		WordsBy.init( document );

		const label = document.querySelector( 'label' );
		const box = document.querySelector( 'input' );

		expect( label.firstChild.nodeValue ).toBe( 'ZIP code' );

		choose( country, 'FR' );

		expect( label.firstChild.nodeValue ).toBe( 'Postcode' );
		expect( box.getAttribute( 'placeholder' ) ).toBe( 'Postcode' );
	} );

	test( 'every box takes the placeholder, and a control named by its label is renamed', () => {
		const words = {
			field: 'country',
			label: { '*': 'State', GB: 'County' },
			placeholder: { '*': 'State', GB: 'County' },
		};

		document.body.innerHTML =
			'<form><select name="s[country]"><option value="US">US</option><option value="GB">GB</option></select>' +
			`<div class="field-kit__field" data-words-by='${ JSON.stringify(
				words
			) }'><label for="st">State</label>` +
			'<select id="st" name="s[st]"></select>' +
			'<input type="text" aria-label="State" placeholder="State">' +
			'<input type="text" class="search" placeholder="State">' +
			'<input type="hidden" name="s[other]" value="x">' +
			'<select aria-label="Something else"></select></div></form>';

		WordsBy.init( document );
		choose( document.querySelector( 'select' ), 'GB' );

		const boxes = document.querySelectorAll( 'input[type="text"]' );

		expect( boxes[ 0 ].getAttribute( 'placeholder' ) ).toBe( 'County' );
		expect( boxes[ 1 ].getAttribute( 'placeholder' ) ).toBe( 'County' );
		expect( boxes[ 0 ].getAttribute( 'aria-label' ) ).toBe( 'County' );
		expect(
			document
				.querySelector( 'input[type="hidden"]' )
				.hasAttribute( 'placeholder' )
		).toBe( false );
		expect(
			document
				.querySelector( 'select[aria-label]' )
				.getAttribute( 'aria-label' )
		).toBe( 'Something else' );
	} );

	test( 'a button group is read by the option chosen, not its first', () => {
		const words = {
			field: 'mode',
			description: {
				flat: 'A fixed amount.',
				percent: 'A share of the cart.',
			},
		};

		document.body.innerHTML =
			'<form><div class="field-kit__button-group">' +
			'<input type="radio" id="m1" name="s[mode]" value="flat">' +
			'<input type="radio" id="m2" name="s[mode]" value="percent" checked>' +
			'</div>' +
			`<div class="field-kit__field" data-words-by='${ JSON.stringify(
				words
			) }'><label for="amt">Amount</label><input id="amt" name="s[amt]"><p class="description"></p></div></form>`;

		WordsBy.init( document );

		const help = document.querySelector( 'p.description' );

		expect( help.textContent ).toBe( 'A share of the cart.' );

		const flat = document.getElementById( 'm1' );

		flat.checked = true;
		flat.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		expect( help.textContent ).toBe( 'A fixed amount.' );

		const percent = document.getElementById( 'm2' );

		percent.checked = true;
		percent.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		expect( help.textContent ).toBe( 'A share of the cart.' );
	} );
} );

test( "a switch's label, which holds the switch, changes as any other", () => {
	document.body.innerHTML =
		'<form><select name="s[type]"><option value="one">One</option><option value="many">Many</option></select>' +
		'<div class="field-kit__field" data-words-by=\'{"field":"type","label":{"many":"One key for all"}}\'>' +
		'<label class="field-kit__checkbox-label" for="k"><input type="checkbox" id="k" name="s[key]" role="switch"> Give a key</label></div></form>';

	WordsBy.init( document );

	const select = document.querySelector( 'select' );
	const label = document.querySelector( 'label' );

	expect( label.textContent ).toBe( ' Give a key' );
	choose( select, 'many' );
	expect( label.textContent ).toBe( ' One key for all' );
	expect( label.querySelector( 'input' ) ).not.toBe( null );
	choose( select, 'one' );
	expect( label.textContent ).toBe( ' Give a key' );
} );
