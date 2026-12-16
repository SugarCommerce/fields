/**
 * Words that follow another field: a field drawn with `data-words-by`
 * (`{ field, label, placeholder, description }`, each but `field` a map of
 * that field's values to words) has its label, its box's placeholder and
 * its description changed as that field changes -- a storage provider's
 * own name for its keys, say, and the shape they come in.
 *
 * They are put on at once for the value the other field holds now, not
 * only when it changes: each repeater row is drawn with the field's own
 * words, whatever its row says (a euro account's row drawn with the
 * pound's example). A value the map does not name gets the map's `*`
 * words when it has some -- "Postcode" for every country but the few
 * with a word of their own -- and otherwise the words the field was drawn
 * with.
 *
 * The placeholder goes on every box in the field (a region's list and its
 * text box alike), and a control named by an `aria-label` that says what
 * the label says -- one with no `<label>` pointing at it -- is renamed with
 * the label.
 *
 * A choice drawn as radios -- a button group -- is read by the option
 * chosen (valueOf()), not the first of its inputs.
 */

import { onChange, ours, sibling, valueOf } from '../../lib/dom';

const WordsBy = {
	/**
	 * The boxes a placeholder goes on.
	 */
	BOXES: 'input:not([type]), input[type="text"], input[type="email"], input[type="url"], input[type="tel"], input[type="search"], input[type="number"], textarea',

	/**
	 * Wire every following field within a root.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, '.field-kit__field[data-words-by]' ).forEach(
			function ( wrap ) {
				if ( wrap.dataset.fkWordsBound ) {
					return;
				}

				let words;

				try {
					words = JSON.parse( wrap.dataset.wordsBy || '{}' );
				} catch {
					return;
				}

				const source = sibling( wrap, words.field );

				if ( ! source ) {
					return;
				}

				wrap.dataset.fkWordsBound = '1';

				const drawn = WordsBy.read( wrap );

				WordsBy.apply( wrap, words, valueOf( source ), drawn );

				onChange( source, function () {
					WordsBy.apply( wrap, words, valueOf( source ), drawn );
				} );
			}
		);
	},

	/**
	 * The words a field was drawn with.
	 *
	 * @param {Element} wrap The field.
	 * @return {Object} label, placeholder, description.
	 */
	read( wrap ) {
		const label = WordsBy.labelText( wrap );
		const box = wrap.querySelector( '[placeholder]' );
		const help = wrap.querySelector( 'p.description' );

		return {
			label: label ? label.nodeValue.trimStart() : '',
			placeholder: box ? box.getAttribute( 'placeholder' ) : '',
			description: help ? help.textContent : '',
		};
	},

	/**
	 * Put one value's words on a field.
	 *
	 * @param {Element} wrap  The field.
	 * @param {Object}  words The maps.
	 * @param {string}  value The other field's value.
	 * @param {Object}  drawn What it was drawn with.
	 */
	apply( wrap, words, value, drawn ) {
		const has = ( map, key ) =>
			Object.prototype.hasOwnProperty.call( map, key );
		const pick = ( kind ) => {
			const map = words[ kind ];

			if ( map && has( map, value ) ) {
				return String( map[ value ] );
			}

			return map && has( map, '*' )
				? String( map[ '*' ] )
				: drawn[ kind ];
		};

		const label = WordsBy.labelText( wrap );

		if ( label && words.label ) {
			const was = label.nodeValue.trim();
			const now = pick( 'label' );

			// The space a switch's words keep from the switch.
			label.nodeValue = /^\s*/.exec( label.nodeValue )[ 0 ] + now;

			wrap.querySelectorAll(
				'input[aria-label], select[aria-label]'
			).forEach( function ( control ) {
				if ( control.getAttribute( 'aria-label' ) === was ) {
					control.setAttribute( 'aria-label', now );
				}
			} );
		}

		const box = wrap.querySelector( 'input, textarea' );

		if ( words.placeholder ) {
			const said = pick( 'placeholder' );

			wrap.querySelectorAll( WordsBy.BOXES ).forEach( function ( each ) {
				if ( said ) {
					each.setAttribute( 'placeholder', said );
				} else {
					each.removeAttribute( 'placeholder' );
				}
			} );
		}

		if ( words.description ) {
			WordsBy.describe( wrap, box, pick( 'description' ) );
		}
	},

	/**
	 * The words of a field's label: the first there are in it, which on a
	 * switch or a box come after the input the label holds.
	 *
	 * @param {Element} wrap The field.
	 * @return {Text|null} The node.
	 */
	labelText( wrap ) {
		const label = wrap.querySelector( 'label[for]' );

		return (
			Array.from( label ? label.childNodes : [] ).find(
				( node ) => 3 === node.nodeType && '' !== node.nodeValue.trim()
			) || null
		);
	},

	/**
	 * Say a field's description, made when it was drawn without one and
	 * hidden when there is nothing to say.
	 *
	 * @param {Element}      wrap The field.
	 * @param {Element|null} box  Its control.
	 * @param {string}       text What to say.
	 */
	describe( wrap, box, text ) {
		let help = wrap.querySelector( 'p.description' );

		if ( ! help && text ) {
			help = wrap.ownerDocument.createElement( 'p' );
			help.className = 'description';

			if ( box && box.id ) {
				help.id = box.id + '__description';

				const by = ( box.getAttribute( 'aria-describedby' ) || '' )
					.split( ' ' )
					.filter( Boolean );

				box.setAttribute(
					'aria-describedby',
					by.concat( help.id ).join( ' ' )
				);
			}

			wrap.appendChild( help );
		}

		if ( help ) {
			help.textContent = text;
			help.hidden = '' === text;
		}
	},
};

export default WordsBy;
