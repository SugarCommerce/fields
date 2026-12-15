/**
 * Options that follow another field: a select drawn with
 * `data-options-by="{key}"` and `data-options` (that field's values, each
 * with its own list) has its list swapped as that field changes -- a
 * storage provider's regions, say.
 *
 * The choice is kept where the new list has it. Where it does not, a
 * creatable control keeps it as typed and any other is emptied. The
 * combobox over it reads the options afresh and is told with
 * `field-kit:refresh`.
 */

import { onChange, ours, sibling, valueOf } from '../../lib/dom';

const OptionsBy = {
	/**
	 * Wire every following select within a root.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, 'select[data-options-by]' ).forEach( function ( select ) {
			if ( select.dataset.fkOptionsBound ) {
				return;
			}

			let lists;

			try {
				lists = JSON.parse( select.dataset.options || '{}' );
			} catch {
				return;
			}

			const source = sibling( select, select.dataset.optionsBy );

			if ( ! source ) {
				return;
			}

			select.dataset.fkOptionsBound = '1';

			onChange( source, function () {
				OptionsBy.swap( select, lists[ valueOf( source ) ] || {} );
			} );
		} );
	},

	/**
	 * Put a new list in a select.
	 *
	 * @param {HTMLSelectElement} select The select.
	 * @param {Object}            list   Value => label.
	 */
	swap( select, list ) {
		const chosen = select.value;
		const creatable = 'true' === select.dataset.creatable;
		const empty = Array.prototype.slice
			.call( select.options )
			.filter( ( option ) => '' === option.value )
			.map( ( option ) => option.cloneNode( true ) );

		select.textContent = '';
		empty.forEach( ( option ) => select.appendChild( option ) );

		const add = function ( value, label ) {
			const option = select.ownerDocument.createElement( 'option' );

			option.value = value;
			option.textContent = label;
			select.appendChild( option );
		};

		Object.keys( list ).forEach( ( value ) => add( value, list[ value ] ) );

		if ( '' !== chosen && ! ( chosen in list ) && creatable ) {
			add( chosen, chosen );
		}

		select.value = chosen in list || creatable ? chosen : '';
		select.dispatchEvent( new Event( 'field-kit:refresh' ) );
		select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	},
};

export default OptionsBy;
