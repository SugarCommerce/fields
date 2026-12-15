/**
 * Options asked of the server: a select drawn with `data-options-from`
 * (`{ field, url, key, waiting }`, SelectType::options_from()) has its list
 * fetched for the value another field holds -- a product's own price
 * options -- as the page loads and each time that field changes.
 *
 * The value is sent as `key` on the query of `url`: an ability's run route
 * with `input[product]=5`, or a plugin's own route with `product=5`. The
 * answer is a list -- `[ { value, label } ]` (`id` for `value` is read too)
 * or a map of value to label -- or `{ options: <one of those>, default }`.
 *
 * As the page loads the saved choice is kept, when the list still has it;
 * after a change the answer's `default` is chosen, or the empty option. A
 * list with nothing in it leaves only the empty option, which says what
 * it was drawn saying (the field's `empty_label`), and a select drawn
 * without one is given none; while the other field
 * holds nothing it says `waiting` instead, and nothing is asked. A request
 * that fails leaves the select as it was. Each value is asked once a page,
 * and an answer for a value changed since is dropped.
 */

import { onChange, ours, sibling, valueOf } from '../../lib/dom';
import { ask } from '../../lib/lookups';

/**
 * Answers already asked for, by address and value.
 *
 * @type {Map<string, Promise<Object|null>>}
 */
const asked = new Map();

const OptionsFrom = {
	/**
	 * Wire every select within a root that asks for its list.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, 'select[data-options-from]' ).forEach( function ( select ) {
			if ( select.dataset.fkOptionsFromBound ) {
				return;
			}

			let from;

			try {
				from = JSON.parse( select.dataset.optionsFrom || '{}' );
			} catch {
				return;
			}

			const source = sibling( select, from.field );

			if ( ! source || ! from.url ) {
				return;
			}

			select.dataset.fkOptionsFromBound = '1';

			const empty = select.querySelector( 'option[value=""]' );

			from.drawn = empty ? empty.textContent : null;

			OptionsFrom.fill( select, from, valueOf( source ), true );

			onChange( source, function () {
				OptionsFrom.fill( select, from, valueOf( source ), false );
			} );
		} );
	},

	/**
	 * Ask for the list for one value and put it in the select.
	 *
	 * @param {HTMLSelectElement} select  The select.
	 * @param {Object}            from    Its `data-options-from`, and `drawn`.
	 * @param {string}            value   The other field's value.
	 * @param {boolean}           loading Whether the page is loading: the
	 *                                    saved choice is kept, and nobody is
	 *                                    told of a change nobody made.
	 */
	fill( select, from, value, loading ) {
		select.dataset.fkOptionsFor = value;

		if ( '' === value ) {
			OptionsFrom.swap(
				select,
				[],
				'',
				from.waiting || from.drawn || ''
			);
			OptionsFrom.told( select, loading );

			return;
		}

		const kept = select.value;

		select.setAttribute( 'aria-busy', 'true' );

		OptionsFrom.answer( from, value ).then( function ( answer ) {
			// The other field has changed since this was asked.
			if ( select.dataset.fkOptionsFor !== value ) {
				return;
			}

			select.removeAttribute( 'aria-busy' );

			if ( null === answer ) {
				return;
			}

			const list = OptionsFrom.list( answer );
			const has = ( choice ) =>
				'' !== choice &&
				list.some( ( option ) => option.value === choice );
			const fallback =
				answer &&
				null !== answer.default &&
				undefined !== answer.default
					? String( answer.default )
					: '';
			let chosen = loading && has( kept ) ? kept : fallback;

			if ( ! has( chosen ) ) {
				chosen = '';
			}

			OptionsFrom.swap( select, list, chosen, from.drawn );
			OptionsFrom.told( select, loading );
		} );
	},

	/**
	 * The server's answer for one value, asked once a page.
	 *
	 * @param {Object} from  The select's `data-options-from`.
	 * @param {string} value The value.
	 * @return {Promise<Object|Array|null>} The answer, or null when it failed.
	 */
	answer( from, value ) {
		const id = from.url + '\n' + from.key + '=' + value;

		if ( ! asked.has( id ) ) {
			let url;

			try {
				url = new URL( from.url, window.location.origin );
			} catch {
				return Promise.resolve( null );
			}

			url.searchParams.set( from.key, value );

			asked.set(
				id,
				ask( url ).then(
					function ( reply ) {
						if ( ! reply.ok ) {
							asked.delete( id );

							return null;
						}

						return reply.json;
					},
					function () {
						asked.delete( id );

						return null;
					}
				)
			);
		}

		return asked.get( id );
	},

	/**
	 * An answer as a list of options.
	 *
	 * @param {Object|Array} answer The server's answer.
	 * @return {Array<{value: string, label: string}>} The options.
	 */
	list( answer ) {
		let options = answer;

		if (
			answer &&
			! Array.isArray( answer ) &&
			'object' === typeof answer.options &&
			null !== answer.options
		) {
			options = answer.options;
		}

		if ( Array.isArray( options ) ) {
			return options
				.filter( ( option ) => option && 'object' === typeof option )
				.map( ( option ) => ( {
					value: String(
						undefined !== option.value ? option.value : option.id
					),
					label: String(
						undefined !== option.label ? option.label : ''
					),
				} ) );
		}

		if ( options && 'object' === typeof options ) {
			return Object.keys( options )
				.filter( ( key ) => 'object' !== typeof options[ key ] )
				.map( ( key ) => ( {
					value: key,
					label: String( options[ key ] ),
				} ) );
		}

		return [];
	},

	/**
	 * Put a list in a select, after its empty option.
	 *
	 * @param {HTMLSelectElement}                     select The select.
	 * @param {Array<{value: string, label: string}>} list   The options.
	 * @param {string}                                chosen The value to choose.
	 * @param {string}                                empty  What the empty option says.
	 */
	swap( select, list, chosen, empty ) {
		const own = select.ownerDocument;
		const add = function ( value, label ) {
			const option = own.createElement( 'option' );

			option.value = value;
			option.textContent = label;
			select.appendChild( option );
		};

		select.textContent = '';

		if ( null !== empty && ! select.multiple ) {
			add( '', empty );
		}

		list.forEach( ( option ) => add( option.value, option.label ) );

		select.value = chosen;
	},

	/**
	 * Tell the combobox over a select its list is new, and -- unless the
	 * page is only loading -- everything else that its value may be.
	 *
	 * @param {HTMLSelectElement} select  The select.
	 * @param {boolean}           loading Whether the page is loading.
	 */
	told( select, loading ) {
		select.dispatchEvent( new Event( 'field-kit:refresh' ) );

		if ( ! loading ) {
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	},

	/**
	 * Forget every answer: the next value is asked again.
	 */
	forget() {
		asked.clear();
	},
};

export default OptionsFrom;
