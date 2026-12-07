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
 * pound's example). A value the map does not name gets the words the
 * field was drawn with.
 */

import { ours, sibling } from '../../lib/dom';

const WordsBy = {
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

				WordsBy.apply( wrap, words, source.value, drawn );

				source.addEventListener( 'change', function () {
					WordsBy.apply( wrap, words, source.value, drawn );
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
			label: label ? label.nodeValue : '',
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
		const pick = ( kind ) =>
			words[ kind ] &&
			Object.prototype.hasOwnProperty.call( words[ kind ], value )
				? String( words[ kind ][ value ] )
				: drawn[ kind ];

		const label = WordsBy.labelText( wrap );

		if ( label && words.label ) {
			label.nodeValue = pick( 'label' );
		}

		const box = wrap.querySelector( 'input, textarea' );

		if ( box && words.placeholder ) {
			const said = pick( 'placeholder' );

			if ( said ) {
				box.setAttribute( 'placeholder', said );
			} else {
				box.removeAttribute( 'placeholder' );
			}
		}

		if ( words.description ) {
			WordsBy.describe( wrap, box, pick( 'description' ) );
		}
	},

	/**
	 * The text node a field's label starts with.
	 *
	 * @param {Element} wrap The field.
	 * @return {Text|null} The node.
	 */
	labelText( wrap ) {
		const label = wrap.querySelector( 'label[for]' );
		const first = label ? label.firstChild : null;

		return first && first.nodeType === 3 ? first : null;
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
