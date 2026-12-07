/**
 * The bar a settings page's save button rides in.
 *
 * wp-register-setting-fields draws "Saved" in it on the load that
 * follows a clean save. That is true until something on the page
 * changes, and from then on it is describing a form that no longer
 * exists -- so a change replaces it with "Unsaved changes", which is
 * true while the form differs from what was saved. Put back as it was --
 * 1 to 2 and back to 1, a switch flipped twice, a row dragged away and
 * back -- and the bar says what it said again. Compared by what the form
 * would send, not by whether anything was touched. The same element, and
 * a status region: the change of words is what is announced.
 *
 * The bar is stuck to the foot of the window while there is more page
 * under it and is the last thing on the page once there is not. Which
 * of the two it is cannot be asked of CSS, so a one-pixel sentinel
 * after the bar is watched: in view, the bar has come to rest and is
 * drawn as the last line of the form (`is-resting`); out of view, it
 * is floating over content and is the docked bar the stylesheet draws
 * by default.
 *
 * A collapsed card also opens when a required control inside it stops
 * the form being sent. The browser reports that against the control,
 * and a control in a closed <details> cannot be focused or shown a
 * message, so without this the Save button would appear to do nothing.
 */

import { t } from '../../lib/config';
import { ours } from '../../lib/dom';

const SettingsBar = {
	init( root ) {
		// On a phone the tabs are one row that scrolls sideways, and
		// the tab being shown may be off the end of it.
		ours( root, '.field-kit__settings-sidebar-link--current' ).forEach(
			function ( link ) {
				const list = link.closest(
					'.field-kit__settings-sidebar-list'
				);

				if ( list && list.scrollWidth > list.clientWidth ) {
					list.scrollLeft =
						link.offsetLeft -
						list.offsetLeft -
						( list.clientWidth - link.offsetWidth ) / 2;
				}
			}
		);

		ours( root, '.field-kit__settings--modern form' ).forEach(
			function ( form ) {
				if ( form.dataset.fkBarBound ) {
					return;
				}

				const status = form.querySelector(
					'.field-kit__settings-status'
				);

				form.dataset.fkBarBound = '1';

				// What the bar said on load ("Saved", or nothing), to say
				// again once the form is back to what was saved.
				const said = status ? status.textContent : '';
				const saidClasses = status ? status.className : '';
				let saved = null;
				let queued = false;

				function compare() {
					queued = false;

					if ( ! status || null === saved ) {
						return;
					}

					const dirty = SettingsBar.values( form ) !== saved;

					if (
						dirty &&
						! status.classList.contains( 'is-unsaved' )
					) {
						status.classList.add( 'is-unsaved' );
						status.textContent = t(
							'unsavedChanges',
							'Unsaved changes'
						);
					} else if (
						! dirty &&
						status.classList.contains( 'is-unsaved' )
					) {
						status.className = saidClasses;
						status.textContent = said;
					}
				}

				// After the event's other handlers -- a repeater
				// renumbering its rows, a colour box filled from its
				// swatch -- so the form is read as it ends up.
				function changed() {
					if ( ! queued ) {
						queued = true;
						window.setTimeout( compare, 0 );
					}
				}

				form.addEventListener( 'input', changed );
				form.addEventListener( 'change', changed );
				form.addEventListener( 'field-kit:change', changed );

				// A row added, removed or dragged into another place
				// changes the form with no input event at all.
				if ( window.MutationObserver ) {
					new window.MutationObserver( changed ).observe( form, {
						childList: true,
						subtree: true,
						attributes: true,
						attributeFilter: [ 'name' ],
					} );
				}

				// What was saved: the form as it stands once every field
				// on the page has been drawn by its script, which may add
				// inputs of its own.
				function snapshot() {
					saved = SettingsBar.values( form );
				}

				window.setTimeout( snapshot, 0 );
				SettingsBar.snapshots.set( form, snapshot );

				SettingsBar.watch(
					form.querySelector( '.field-kit__settings-savebar' )
				);

				// Capturing: `invalid` does not bubble.
				form.addEventListener(
					'invalid',
					function ( event ) {
						const card = event.target.closest(
							'details.field-kit__settings-card'
						);

						if ( card ) {
							card.open = true;
						}
					},
					true
				);
			}
		);
	},

	/**
	 * Each form's way to take its saved values again, for a script that
	 * fills the form in after it is drawn.
	 */
	snapshots: new WeakMap(),

	/**
	 * Take a form's saved values again, as it now stands.
	 *
	 * @param {Element} form The settings form.
	 */
	resnapshot( form ) {
		const take = SettingsBar.snapshots.get( form );

		if ( take ) {
			take();
		}
	},

	/**
	 * What a form would send, in one string: each name and value, in
	 * order. Two forms that would send the same are the same, however
	 * they got there -- a switch flipped and flipped back, a row
	 * dragged away and back.
	 *
	 * @param {Element} form The form.
	 * @return {string} Its values.
	 */
	values( form ) {
		const out = [];

		new window.FormData( form ).forEach( function ( value, name ) {
			if ( 'string' === typeof value ) {
				out.push( name + '=' + value );
			}
		} );

		return out.join( '&' );
	},

	/**
	 * Say on the bar whether it is floating over the page or at rest.
	 *
	 * @param {Element|null} bar The save bar.
	 */
	watch( bar ) {
		if ( ! bar || ! window.IntersectionObserver ) {
			return;
		}

		const sentinel = document.createElement( 'span' );

		sentinel.className = 'field-kit__settings-savebar-end';
		sentinel.setAttribute( 'aria-hidden', 'true' );
		bar.insertAdjacentElement( 'afterend', sentinel );

		new window.IntersectionObserver( function ( entries ) {
			bar.classList.toggle( 'is-resting', entries[ 0 ].isIntersecting );
		} ).observe( sentinel );
	},
};

export default SettingsBar;
