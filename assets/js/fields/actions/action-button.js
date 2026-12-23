/**
 * Buttons that run an action: a licence's activate and deactivate, an
 * email's preview and test send, and whatever a plugin wires up -- each posts
 * a payload, names a handler and shows what came back.
 */

import { ask } from '../../dialog/ask';
import { config, fill, icon, t } from '../../lib/config';
import { announce, bound, mine, ours, swapIcon } from '../../lib/dom';
import { request } from '../../lib/request';

const ActionButton = {
	/**
	 * Bind every action button within a root.
	 *
	 * One handler for licences, email previews, test sends and whatever
	 * a consumer wires up: they are all the same shape — post a payload,
	 * name a handler, show what came back.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		// Every time, for buttons drawn since: one already noted is kept.
		ActionButton.remember( root );

		if ( bound( root, 'ActionButton' ) ) {
			return;
		}

		root.addEventListener( 'click', function ( event ) {
			const button = event.target.closest(
				'[data-endpoint][data-action]'
			);

			// Another plugin's copy of the kit runs its own; and a click
			// heard on two roots -- the page, and a panel set up inside it
			// -- runs once.
			if (
				! button ||
				button.disabled ||
				! mine( button ) ||
				ActionButton.heard.has( event )
			) {
				return;
			}

			ActionButton.heard.add( event );
			event.preventDefault();
			ActionButton.run( button );
		} );
	},

	/**
	 * The clicks already run, so a root inside another runs one once.
	 *
	 * @type {WeakSet<Event>}
	 */
	heard: new WeakSet(),

	/**
	 * Run one button's action: after its question (`confirm`), if it has
	 * one, is answered yes.
	 *
	 * @param {HTMLButtonElement} button The button.
	 * @return {Promise<void>} Settles once the action is under way, or was not.
	 */
	async run( button ) {
		// A button that checks what is saved says so, rather than check it,
		// while its card holds changes that are not saved yet: the answer
		// would be about the old values with the new ones on the screen.
		if ( button.dataset.unsaved && ActionButton.changed( button ) ) {
			const own =
				button.closest( '.field-kit__field' ) || button.parentNode;

			ActionButton.report( own, own.querySelector( '[aria-live]' ), {
				success: false,
				message: button.dataset.unsaved,
				data: { tone: 'warning' },
			} );

			return;
		}

		if (
			button.dataset.confirm &&
			! ( await ask( ActionButton.question( button ) ) )
		) {
			return;
		}

		// A button outside a field collects from its own container, never
		// from the document: that would send every named input on the
		// page -- other licence keys, password fields -- to this one's
		// endpoint.
		const wrap = button.closest( '.field-kit__field' ) || button.parentNode;
		const status = wrap.querySelector( '[aria-live]' );
		const spinner = wrap.querySelector( '.spinner' );

		ActionButton.syncEditors( wrap );

		const payload = ActionButton.payload( button, wrap );

		// Anything else on the page that belongs in this request can add
		// itself: a listener is handed the payload and writes to it. A
		// screen with one card for how every email looks sends that card
		// with each email's preview this way, and the field stays
		// ignorant of the screen it happens to be on.
		button.dispatchEvent(
			new CustomEvent( 'fieldkit:action-payload', {
				bubbles: true,
				detail: { action: button.dataset.action, payload },
			} )
		);

		// Disabled for the duration, or an impatient double click runs a
		// licence activation twice. A check's report is dimmed meanwhile,
		// and stays where it is until the answer takes its place.
		const check = button.closest( '.field-kit__check' );

		button.disabled = true;

		if ( check ) {
			check.classList.add( 'is-busy' );
			check.setAttribute( 'aria-busy', 'true' );
		}

		if ( spinner ) {
			spinner.classList.add( 'is-active' );
		}

		request( button.dataset.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': button.dataset.nonce || config.restNonce || '',
			},
			body: JSON.stringify( {
				action: button.dataset.action,
				payload,
			} ),
		} )
			.then( function ( response ) {
				return response.json().catch( function () {
					return {
						success: false,
						message: t( 'actionFailed', 'That did not work.' ),
					};
				} );
			} )
			.then( function ( result ) {
				ActionButton.report( wrap, status, result );
			} )
			.catch( function () {
				ActionButton.report( wrap, status, {
					success: false,
					message: t( 'actionFailed', 'That did not work.' ),
				} );
			} )
			.finally( function () {
				button.disabled = false;

				if ( check ) {
					check.classList.remove( 'is-busy' );
					check.removeAttribute( 'aria-busy' );
				}

				if ( spinner ) {
					spinner.classList.remove( 'is-active' );
				}
			} );
	},

	/**
	 * A button's question, in the page: its `confirm`, with yes in the
	 * button's own words -- "Deactivate", not "OK" -- and red for a button
	 * that takes something away (a licence's Deactivate).
	 *
	 * @param {HTMLButtonElement} button The button.
	 * @return {Object} What to ask (the dialog module's ask()).
	 */
	question( button ) {
		return {
			title: button.dataset.confirm,
			accept: button.textContent.trim() || t( 'actionGo', 'Go ahead' ),
			cancel: t( 'cancel', 'Cancel' ),
			danger: button.classList.contains( 'field-kit__button--delete' ),
		};
	},

	/**
	 * What each button with an `unsaved` message saw in its card on load.
	 *
	 * @type {WeakMap<HTMLButtonElement, string>}
	 */
	saved: new WeakMap(),

	/**
	 * Note what the card around each such button holds, once every field
	 * in it has been drawn by its script (which may add inputs of its own).
	 *
	 * @param {Element} root Container.
	 */
	remember( root ) {
		window.setTimeout( function () {
			ours( root, '[data-endpoint][data-unsaved]' ).forEach(
				function ( button ) {
					if ( ! ActionButton.saved.has( button ) ) {
						ActionButton.saved.set(
							button,
							ActionButton.values( button )
						);
					}
				}
			);
		}, 0 );
	},

	/**
	 * Whether the button's card differs from what it held on load.
	 *
	 * @param {HTMLButtonElement} button The button.
	 * @return {boolean} Changed.
	 */
	changed( button ) {
		return (
			ActionButton.saved.has( button ) &&
			ActionButton.saved.get( button ) !== ActionButton.values( button )
		);
	},

	/**
	 * What the button's card would send, as one string: its settings card,
	 * or the form when it is in none. The button's own field is left out.
	 *
	 * @param {HTMLButtonElement} button The button.
	 * @return {string} The values.
	 */
	values( button ) {
		const scope =
			button.closest( '.field-kit__settings-card' ) ||
			button.closest( 'form' );

		if ( ! scope ) {
			return '';
		}

		const own = button.closest( '.field-kit__field' );
		const parts = [];

		scope.querySelectorAll( '[name]' ).forEach( function ( input ) {
			if (
				( own && own.contains( input ) ) ||
				( ( input.type === 'checkbox' || input.type === 'radio' ) &&
					! input.checked )
			) {
				return;
			}

			parts.push( input.name + '=' + input.value );
		} );

		return parts.join( '\n' );
	},

	/**
	 * Write every visual editor in a field through to its textarea.
	 *
	 * A visual editor keeps what is typed in an iframe and copies it to
	 * the textarea of the same name when the form is submitted. A button
	 * is not a submit, so the payload below read the textarea as it was
	 * when the page loaded: a preview of an email showed none of what
	 * had just been typed into it.
	 *
	 * Only an editor that is showing. On its Code tab the textarea is
	 * what is being typed into, and saving the hidden visual editor over
	 * it would undo that.
	 *
	 * @param {Element} wrap The field wrapper.
	 */
	syncEditors( wrap ) {
		if ( ! window.tinymce ) {
			return;
		}

		wrap.querySelectorAll( 'textarea[id]' ).forEach( function ( textarea ) {
			const editor = window.tinymce.get( textarea.id );

			if ( editor && ! editor.isHidden() ) {
				editor.save();
			}
		} );
	},

	/**
	 * Collect what the field wants to send.
	 *
	 * A licence sends its key, an email its subject and body. Rather than
	 * a rule per type, every named input inside the field travels.
	 *
	 * @param {HTMLButtonElement} button The button.
	 * @param {Element}           wrap   The field wrapper.
	 * @return {Object} Payload.
	 */
	payload( button, wrap ) {
		const payload = {};
		const key = wrap.dataset ? wrap.dataset.fieldKey : '';

		wrap.querySelectorAll( '[name]' ).forEach( function ( input ) {
			if ( input.type === 'checkbox' || input.type === 'radio' ) {
				if ( ! input.checked ) {
					return;
				}
			}

			// Bracketed names are the field's own structure; the last
			// segment is what a handler is going to look for.
			const name = input.name.replace( /^.*\[([^\]]+)\]$/, '$1' );

			payload[ name ] = input.value;

			// And under `value`, for the field's own control.
			//
			// Otherwise a handler has to know the field key to find it,
			// which differs per screen for the same field: a licence is
			// `apfd_license` on a term screen and `apfd_every_license` on
			// a settings page, so a handler written for one silently read
			// nothing on the other and reported the box as empty.
			if ( key && name === key ) {
				payload.value = input.value;
			}
		} );

		return payload;
	},

	/**
	 * Show the outcome.
	 *
	 * Written into the field's own live region, so it is announced where
	 * it happened rather than shouted from the page, and given a notice
	 * class so success and failure do not read identically.
	 *
	 * @param {Element} wrap   The field wrapper.
	 * @param {Element} status The live region.
	 * @param {Object}  result What came back.
	 */
	report( wrap, status, result ) {
		const message =
			result.message ||
			( result.success
				? t( 'actionDone', 'Done.' )
				: t( 'actionFailed', 'That did not work.' ) );

		const check = status ? status.closest( '.field-kit__check' ) : null;

		if ( check ) {
			ActionButton.rows( check, status, result, message );
		} else if ( status ) {
			const data = result.data || {};
			let tone = result.success ? 'success' : 'error';

			// A handler may say it more softly: worked, with a but.
			if ( [ 'success', 'warning', 'error' ].includes( data.tone ) ) {
				tone = data.tone;
			}

			status.classList.remove(
				'field-kit__status--success',
				'field-kit__status--warning',
				'field-kit__status--error'
			);
			status.classList.add( 'field-kit__status--' + tone );
			announce( status, message );
		}

		// The quiet line under it ("Checked just now"): what the handler
		// says, or nothing -- never the line from the last time.
		const note = wrap.querySelector( '.field-kit__action-note' );

		if ( note ) {
			const said =
				result.data && 'string' === typeof result.data.note
					? result.data.note
					: '';

			note.textContent = said;
			note.hidden = '' === said;
		}

		// A handler may hand back markup to show — an email preview, for
		// instance — which goes in a region of its own rather than into
		// the live region, where it would be read out in full. A check's
		// is about the answer it came with, so a new answer without any
		// takes the old away.
		const preview = wrap.querySelector( '.field-kit__action-preview' );

		if ( preview && result.data && result.data.html ) {
			preview.innerHTML = result.data.html;
			preview.hidden = false;
		} else if ( preview && check ) {
			preview.replaceChildren();
			preview.hidden = true;
		}

		// Or the new state of the field it acted on, which is what a
		// licence activation has to hand back: an action that succeeds
		// and leaves the field showing the state it was in before is an
		// action that looks like it failed.
		if ( result.success && result.data && result.data.state ) {
			ActionButton.applyState( wrap, result.data.state );
		}

		// Or how its card stands now -- a check that found the keys work
		// -- for the pill beside the card's title.
		if ( result.data && result.data.status && result.data.status.label ) {
			ActionButton.cardStatus( wrap, result.data.status );
		}
	},

	/**
	 * A check's answer, as rows: the handler's `data.rows`, or its message
	 * as one row. The block takes the worst row's tone.
	 *
	 * @param {Element} check   The check's block.
	 * @param {Element} region  Its live region, where the rows go.
	 * @param {Object}  result  What came back.
	 * @param {string}  message What it said, for a handler with no rows.
	 */
	rows( check, region, result, message ) {
		const data = result.data || {};
		const tones = [ 'success', 'warning', 'error' ];
		let rows = Array.isArray( data.rows ) ? data.rows : null;

		if ( ! rows ) {
			rows = [
				{
					tone: tones.includes( data.tone )
						? data.tone
						: ( result.success && 'success' ) || 'error',
					label: '',
					detail: message,
				},
			];
		}

		const list = document.createElement( 'ul' );
		let worst = -1;

		list.className = 'field-kit__check-list';

		rows.forEach( function ( row ) {
			const tone = tones.includes( row.tone ) ? row.tone : 'warning';
			const item = document.createElement( 'li' );
			const mark = document.createElement( 'span' );
			const said = document.createElement( 'span' );
			const word = document.createElement( 'span' );
			const text = document.createElement( 'span' );
			const holder = document.createElement( 'template' );

			worst = Math.max( worst, tones.indexOf( tone ) );

			item.className =
				'field-kit__check-row field-kit__check-row--' + tone;
			mark.className = 'field-kit__check-icon';
			holder.innerHTML = icon( tone );

			if ( holder.content.firstElementChild ) {
				mark.appendChild( holder.content.firstElementChild );
			}

			word.className = 'screen-reader-text';
			word.textContent =
				t(
					'check' + tone.charAt( 0 ).toUpperCase() + tone.slice( 1 ),
					tone
				) + ' ';
			mark.appendChild( word );

			text.className = 'field-kit__check-text';

			if ( row.label ) {
				const label = document.createElement( 'strong' );

				label.className = 'field-kit__check-label';
				label.textContent = String( row.label );
				text.appendChild( label );
				text.appendChild( document.createTextNode( ' ' ) );
			}

			if ( row.detail ) {
				said.className = 'field-kit__check-detail';
				said.textContent = String( row.detail );
				text.appendChild( said );
			}

			if ( row.code ) {
				text.appendChild( document.createTextNode( ' ' ) );
				text.appendChild( ActionButton.code( String( row.code ) ) );
			}

			item.appendChild( mark );
			item.appendChild( text );
			list.appendChild( item );
		} );

		region.replaceChildren( list );

		tones.forEach( function ( tone ) {
			check.classList.remove( 'field-kit__check--' + tone );
		} );

		if ( worst >= 0 ) {
			check.classList.add( 'field-kit__check--' + tones[ worst ] );
		}
	},

	/**
	 * A value in code with a Copy button, as the clipboard field copies.
	 *
	 * @param {string} value What to show and copy.
	 * @return {Element} The markup.
	 */
	code( value ) {
		const wrap = document.createElement( 'span' );
		const code = document.createElement( 'code' );
		const button = document.createElement( 'button' );
		const success = document.createElement( 'span' );
		const status = document.createElement( 'span' );

		wrap.className = 'field-kit__clipboard field-kit__check-code';
		code.textContent = value;
		wrap.dataset.value = value;
		button.type = 'button';
		button.className = 'button button-small field-kit__clipboard-copy';
		button.setAttribute(
			'aria-label',
			fill( t( 'copyThis', 'Copy %s' ), value )
		);
		button.textContent = t( 'copy', 'Copy' );
		success.className = 'success hidden field-kit__clipboard-success';
		success.setAttribute( 'aria-hidden', 'true' );
		success.textContent = t( 'copiedShort', 'Copied!' );
		status.className = 'field-kit__clipboard-status screen-reader-text';
		status.setAttribute( 'aria-live', 'polite' );

		wrap.append( code, button, success, status );

		return wrap;
	},

	/**
	 * Put a new state in the pill of the tab the button is in, where that
	 * tab has one, or beside the title of the button's card.
	 *
	 * @param {Element} wrap   The field.
	 * @param {Object}  status `label`, and `tone`: success, warning, error,
	 *                         info or neutral.
	 */
	cardStatus( wrap, status ) {
		const tones = [ 'success', 'warning', 'error', 'info', 'neutral' ];
		const tone = tones.includes( status.tone ) ? status.tone : 'neutral';
		const panel = wrap.closest( '.field-kit__panel-body' );
		const tab = panel
			? document.getElementById( panel.getAttribute( 'aria-labelledby' ) )
			: null;
		const pills = [ tab, panel ]
			.map(
				( from ) =>
					from && from.querySelector( '.field-kit__panel-tab-status' )
			)
			.filter( Boolean );

		if ( pills.length > 0 ) {
			// On the tab, and in the heading that stands in for it.
			pills.forEach( ( pill ) => {
				pill.className =
					'field-kit__panel-tab-status field-kit__panel-tab-status--' +
					tone;
				pill.textContent = String( status.label );
			} );

			return;
		}

		const card = wrap.closest( '.field-kit__settings-card' );
		const title = card
			? card.querySelector( '.field-kit__settings-card-title' )
			: null;

		if ( ! title ) {
			return;
		}

		let pill = title.querySelector( '.field-kit__settings-card-status' );

		if ( ! pill ) {
			pill = document.createElement( 'span' );
			title.appendChild( pill );
		}

		pill.className =
			'field-kit__settings-card-status field-kit__settings-card-status--' +
			tone;
		pill.textContent = String( status.label );
	},

	/**
	 * Put a field into the state a handler reported.
	 *
	 * Only the licence field has a state to be in; everything else is a
	 * button that does something and says what happened. Written here
	 * rather than in a module of its own because this is where the
	 * response arrives, and a second listener for the same fetch would be
	 * a second place for the two to drift apart.
	 *
	 * @param {Element} wrap  The field.
	 * @param {Object}  state What it is now.
	 */
	applyState( wrap, state ) {
		const licence = wrap.querySelector( '.field-kit__license' );

		if ( ! licence ) {
			return;
		}

		const active = !! state.active;
		const badge = wrap.querySelector( '.field-kit__license-state' );
		const text = wrap.querySelector( '.field-kit__license-state-text' );
		const glyph = badge && badge.querySelector( '.sugarcommerce-icon' );
		const button = wrap.querySelector( '.field-kit__license-action' );
		const input = wrap.querySelector( '.field-kit__license-key' );
		const meta = wrap.querySelector( '.field-kit__license-meta' );
		const sites = wrap.querySelector( '.field-kit__license-sites' );

		if ( badge ) {
			badge.classList.toggle(
				'field-kit__license-state--active',
				active
			);
			badge.classList.toggle(
				'field-kit__license-state--inactive',
				! active
			);
		}

		if ( text ) {
			text.textContent = active
				? licence.dataset.labelActive
				: licence.dataset.labelInactive;
		}

		swapIcon( glyph, active ? 'active' : 'inactive' );

		if ( button ) {
			button.textContent = active
				? button.dataset.labelDeactivate
				: button.dataset.labelActivate;

			// The registered name of the *other* action, so the next
			// press reaches the handler that undoes this one.
			button.dataset.action = active
				? button.dataset.actionDeactivate || ''
				: button.dataset.actionActivate || '';

			button.classList.toggle( 'field-kit__button--delete', active );
		}

		// The key is masked while a licence is active, and the box is
		// read-only — there is nothing to type until it is released.
		if ( input ) {
			input.readOnly = active;

			if ( typeof state.key === 'string' ) {
				input.value = state.key;
			}
		}

		if (
			sites &&
			meta &&
			Array.isArray( state.sites ) &&
			2 === state.sites.length
		) {
			sites.hidden = false;
			sites.textContent = fill(
				meta.dataset.sitesTemplate || '%1$s of %2$s sites',
				state.sites[ 0 ],
				state.sites[ 1 ]
			);
		}
	},
};

export default ActionButton;
