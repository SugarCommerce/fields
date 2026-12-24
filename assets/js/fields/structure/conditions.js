/**
 * Conditional logic: a field shown only while the fields its
 * `data-conditions` names hold what they say.
 *
 * The list is PHP's Conditions::to_array(): every entry must hold, and an
 * entry `{ any: [ [...], [...] ] }` holds when every condition of one of
 * its groups does.
 */

import { bound, ours, ownControl } from '../../lib/dom';

const Conditions = {
	/**
	 * Bind every conditional field within a root.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, '[data-conditions]' ).forEach( function ( field ) {
			Conditions.evaluate( field );
		} );

		if ( bound( root, 'Conditions' ) ) {
			return;
		}

		// One delegated listener rather than one per watched input: the
		// watched field may not exist yet inside a repeater row. And the
		// fields are looked up on each event rather than held from init:
		// a list taken then would miss every row added since and keep
		// every row removed since alive.
		//
		// field-kit:change is the kit's own signal, used where firing a
		// native change would be read by the control that wrote the value
		// as a fresh edit. See ColorPicker.
		[ 'change', 'input', 'field-kit:change' ].forEach( function ( type ) {
			root.addEventListener(
				type,
				function () {
					ours( root, '[data-conditions]' ).forEach(
						function ( field ) {
							Conditions.evaluate( field );
						}
					);
				},
				true
			);
		} );
	},

	/**
	 * Show or hide one field.
	 *
	 * @param {Element} field Field wrapper.
	 */
	evaluate( field ) {
		let conditions;

		try {
			conditions = JSON.parse( field.getAttribute( 'data-conditions' ) );
		} catch {
			return;
		}

		// Always a list. A map has no forEach, which is exactly how the
		// predecessor died when config was passed through unnormalised.
		if ( ! Array.isArray( conditions ) ) {
			return;
		}

		const met = Conditions.met( conditions, function ( key ) {
			return Conditions.valueOf( field, key );
		} );

		// On a settings, term or user screen a field is one cell of a
		// table row, and hiding the cell's contents leaves the row's
		// header behind — the label of a field that is not there. The row
		// is only taken when this wrapper is the row's own field: a
		// conditional field nested inside a repeater must not take the
		// whole repeater's row with it.
		const row = field.closest( 'tr' );
		const target =
			row && row.querySelector( '.field-kit__field' ) === field
				? row
				: field;

		target.hidden = ! met;

		// Hidden inputs are still submitted, and a disabled one is not —
		// the server deletes a field whose conditions fail, but not
		// submitting it in the first place keeps the two agreeing.
		//
		// What is disabled here is marked, and only that is switched on
		// again. A control drawn disabled is disabled for a reason of its
		// own: a locked field's, whose value a save ignores, and the mark
		// that a stored secret is to be removed, which the form sends only
		// once Remove is pressed. The mark is an attribute so that a row's
		// copy has it too.
		//
		// A region field is two controls of one name, and the one
		// standing down is hidden and disabled so that only the other
		// posts. Showing the field must not switch it back on. An
		// address is the same twice over: its region, and the parts its
		// country has no place for, kept hidden for the next country.
		field
			.querySelectorAll( 'input, select, textarea' )
			.forEach( function ( input ) {
				if ( ! met ) {
					if ( ! input.disabled ) {
						input.disabled = true;
						input.dataset.fkUnmet = '1';
					}

					return;
				}

				if ( ! input.dataset.fkUnmet ) {
					return;
				}

				// Still in something hidden by conditions of its own: a
				// field shown in a fold that is not.
				if ( input.closest( '[data-conditions][hidden]' ) ) {
					return;
				}

				delete input.dataset.fkUnmet;

				const address = input.closest( '.field-kit__address' );
				const standing =
					address &&
					( input.hidden ||
						( input.parentElement &&
							input.parentElement.closest( '[hidden]' ) &&
							address.contains(
								input.parentElement.closest( '[hidden]' )
							) ) );

				input.disabled =
					( input.hidden &&
						!! input.closest( '.field-kit__region' ) ) ||
					!! standing;
			} );
	},

	/**
	 * Whether a list of conditions holds: every entry, where an entry
	 * with `any` holds when one of its groups holds as a whole.
	 *
	 * @param {Array}    conditions The list, as PHP normalised it.
	 * @param {Function} read       Field key to its current value.
	 * @return {boolean} Whether it holds.
	 */
	met( conditions, read ) {
		return ( Array.isArray( conditions ) ? conditions : [] ).every(
			function ( condition ) {
				if ( condition && Array.isArray( condition.any ) ) {
					return condition.any.some( function ( group ) {
						return (
							Array.isArray( group ) &&
							Conditions.met( group, read )
						);
					} );
				}

				return Conditions.matches( condition, read( condition.field ) );
			}
		);
	},

	/**
	 * Read the current value of a watched field.
	 *
	 * @param {Element} field Field wrapper doing the watching.
	 * @param {string}  key   Watched field key.
	 * @return {*} Current value.
	 */
	valueOf( field, key ) {
		const scope =
			field.closest( '.field-kit__repeater-row' ) || field.ownerDocument;
		const selector = '[data-field-key="' + window.CSS.escape( key ) + '"]';

		// A part of an email's panel watches its own panel's first: every
		// email has an `enabled`, and a summary's day its own frequency.
		const panel = field.closest( '.field-kit__email' );
		const target =
			( panel && panel.querySelector( selector ) ) ||
			scope.querySelector( selector );

		return target ? Conditions.read( target ) : null;
	},

	/**
	 * The value a field holds, as a condition compares it.
	 *
	 * @param {Element} target The watched field's wrapper.
	 * @return {*} Its value: a choice's value, a list of them, or the text.
	 */
	read( target ) {
		target = ownControl( target );

		const checked = target.querySelectorAll(
			'input[type="checkbox"]:checked, input[type="radio"]:checked'
		);

		if ( checked.length ) {
			return checked.length === 1
				? checked[ 0 ].value
				: Array.from( checked ).map( function ( i ) {
						return i.value;
					} );
		}

		if (
			target.querySelector(
				'input[type="checkbox"], input[type="radio"]'
			)
		) {
			return '';
		}

		// Not the box of a combobox. An enhanced select is drawn as a
		// text box to search in with the real select behind it, and
		// the box comes first: it holds "Germany" where the select
		// holds DE, and a condition is written against the value.
		const input = target.querySelector(
			'input:not(.field-kit__combobox-input), select, textarea'
		);

		return input ? input.value : null;
	},

	/**
	 * Evaluate one condition.
	 *
	 * Comparisons are loose for the same reason they are on the server:
	 * a value read off a form is a string and config is written in PHP,
	 * so "1" has to equal 1.
	 *
	 * @param {Object} condition Condition.
	 * @param {*}      current   Current value.
	 * @return {boolean} Whether it is met.
	 */
	matches( condition, current ) {
		const expected = condition.value;

		switch ( condition.operator ) {
			case '!=':
				return current != expected; // eslint-disable-line eqeqeq
			case '>':
				return parseFloat( current ) > parseFloat( expected );
			case '>=':
				return parseFloat( current ) >= parseFloat( expected );
			case '<':
				return parseFloat( current ) < parseFloat( expected );
			case '<=':
				return parseFloat( current ) <= parseFloat( expected );
			case 'in':
				return [].concat( expected ).some( function ( one ) {
					return one == current; // eslint-disable-line eqeqeq
				} );
			case 'not_in':
				return ! [].concat( expected ).some( function ( one ) {
					return one == current; // eslint-disable-line eqeqeq
				} );
			case 'contains':
				return String( current ).indexOf( String( expected ) ) !== -1;
			case 'not_contains':
				return String( current ).indexOf( String( expected ) ) === -1;
			case 'empty':
				return ! current || ! String( current ).length;
			case 'not_empty':
				return !! current && !! String( current ).length;
			default:
				return current == expected; // eslint-disable-line eqeqeq
		}
	},
};

export default Conditions;
