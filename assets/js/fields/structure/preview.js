/**
 * A preview of what the server makes of what is being typed
 * (Types\Layout\PreviewType): it follows the controls its field names, in
 * the same form or panel, and a moment after the typing stops -- at once
 * for a choice or a switch -- sends their values to its handler and draws
 * the answer. Only the latest answer is drawn: a slow one for what was in
 * the box a moment ago never replaces a fast one for what is in it now.
 */

import { ours } from '../../lib/dom';
import { ask, endpoint } from '../../lib/lookups';

/**
 * Whether a control is one a preview follows, by its name or the end of
 * one in brackets (`statement_name` is `settings[statement_name]`).
 *
 * @param {Element}  control The control.
 * @param {string[]} watch   The names followed.
 * @return {string|null} The name it answers to, or null.
 */
export function watched( control, watch ) {
	const name = control && control.name ? String( control.name ) : '';

	if ( ! name ) {
		return null;
	}

	return (
		watch.find(
			( wanted ) => name === wanted || name.endsWith( '[' + wanted + ']' )
		) || null
	);
}

/**
 * The values a preview follows, as they stand: a ticked box's value (or
 * nothing), the chosen one of a set of choices, anything else's value.
 *
 * @param {Element}  scope The form or panel.
 * @param {string[]} watch The names followed.
 * @return {Object<string, string>} By name.
 */
export function valuesOf( scope, watch ) {
	const values = {};

	watch.forEach( ( wanted ) => ( values[ wanted ] = '' ) );

	scope
		.querySelectorAll( 'input, select, textarea' )
		.forEach( ( control ) => {
			const wanted = watched( control, watch );

			if ( ! wanted || control.disabled ) {
				return;
			}

			if ( 'checkbox' === control.type || 'radio' === control.type ) {
				if ( control.checked ) {
					values[ wanted ] = String( control.value );
				}

				return;
			}

			values[ wanted ] = String( control.value );
		} );

	return values;
}

const Preview = {
	/**
	 * Follow every preview's controls within a root.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, '.field-kit__preview[data-preview]' ).forEach(
			( preview ) => {
				if ( preview.dataset.fkPreviewBound ) {
					return;
				}

				preview.dataset.fkPreviewBound = '1';
				Preview.bind( preview );
			}
		);
	},

	/**
	 * Follow one preview's controls.
	 *
	 * @param {Element} preview The preview.
	 */
	bind( preview ) {
		const scope =
			preview.closest( 'form' ) ||
			preview.closest( '.wp-flyout' ) ||
			preview.ownerDocument;
		let watch = [];

		try {
			watch = JSON.parse( preview.dataset.previewWatch || '[]' );
		} catch {
			watch = [];
		}

		const wait = parseInt( preview.dataset.previewWait, 10 ) || 0;
		let timer = 0;
		let asked = 0;

		const update = () => {
			const url = endpoint( 'preview', {} );
			const mine = ++asked;

			if ( ! url ) {
				return;
			}

			ask( url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( {
					name: preview.dataset.preview,
					values: valuesOf( scope, watch ),
				} ),
			} ).then( ( { ok, json } ) => {
				if ( ok && mine === asked && 'string' === typeof json.html ) {
					preview.innerHTML = json.html;
				}
			} );
		};

		const heard = ( event ) => {
			if ( ! watched( event.target, watch ) ) {
				return;
			}

			window.clearTimeout( timer );

			if ( 'change' === event.type ) {
				update();

				return;
			}

			timer = window.setTimeout( update, wait );
		};

		scope.addEventListener( 'input', heard );
		scope.addEventListener( 'change', heard );
	},
};

export default Preview;
