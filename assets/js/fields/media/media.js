/**
 * Media: one image or file, chosen from the media library or a file source
 * another plugin offers.
 *
 * Whatever is chosen is said on the field with `field-kit:media-chosen`
 * (bubbling; `detail.attachment`, as the media library gives it), after
 * its value's `change`, for a script that wants more of the file than the
 * value keeps -- its title, its id beside an address.
 */

import { ours } from '../../lib/dom';
import Repeater from '../structure/repeater';

const Media = {
	/**
	 * Bind every single-item media field within a root.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, '.field-kit__media' ).forEach( function ( wrap ) {
			// Before the bound check: init() runs again at load, and a
			// source's script that arrived late shows its button then.
			Media.sources( wrap );

			if ( wrap.dataset.fkBound ) {
				return;
			}

			wrap.dataset.fkBound = '1';

			wrap.addEventListener( 'click', function ( event ) {
				if ( event.target.closest( '.field-kit__media-choose' ) ) {
					event.preventDefault();
					Media.open( wrap );
				}

				const sourceButton = event.target.closest(
					'.field-kit__media-source'
				);

				if ( sourceButton ) {
					event.preventDefault();
					Media.fromSource( wrap, sourceButton.dataset.source );
				}

				if ( event.target.closest( '.field-kit__media-clear' ) ) {
					event.preventDefault();
					Media.clear( wrap );
				}
			} );

			// A size chosen over the picture: the picture is redrawn at it.
			wrap.addEventListener( 'change', function ( event ) {
				if (
					event.target.matches &&
					event.target.matches( '.field-kit__media-size-input' )
				) {
					Media.size( wrap, event.target );
				}
			} );
		} );
	},

	/**
	 * Draw the picture at the height of the size chosen.
	 *
	 * On its frame, so the picture inside -- the one there now or one
	 * chosen after -- is drawn at it without being touched.
	 *
	 * @param {Element} wrap  The field.
	 * @param {Element} input The size's radio.
	 */
	size( wrap, input ) {
		const stage = wrap.querySelector( '.field-kit__media-stage' );
		const height = parseInt( input.dataset.height, 10 );

		if ( stage && height > 0 ) {
			stage.style.setProperty(
				'--field-kit-media-height',
				height + 'px'
			);
		}
	},

	/**
	 * Show a source's button only when its script registered it.
	 *
	 * A source that failed to load must not leave a button that does
	 * nothing.
	 *
	 * @param {Element} wrap The field.
	 */
	sources( wrap ) {
		const registry = window.sugarcommerceFileSources || {};

		wrap.querySelectorAll( '.field-kit__media-source' ).forEach(
			function ( button ) {
				const source = registry[ button.dataset.source ];

				button.hidden = ! source || typeof source.pick !== 'function';
			}
		);
	},

	/**
	 * Fill the field from another source: a bucket, a cloud drive.
	 *
	 * Through apply(), the path a media-library choice takes, so the
	 * preview, the file name, the button's label and Remove follow.
	 *
	 * @param {Element} wrap The field.
	 * @param {string}  id   The source's key in window.sugarcommerceFileSources.
	 * @return {Promise|undefined} The pick, when there was a source to ask.
	 */
	fromSource( wrap, id ) {
		const source = ( window.sugarcommerceFileSources || {} )[ id ];

		if ( ! source || typeof source.pick !== 'function' ) {
			return;
		}

		return Promise.resolve(
			source.pick( {
				accept: ( wrap.dataset.accept || '' )
					.split( ',' )
					.filter( Boolean ),
				returns: 'address',
			} )
		).then(
			function ( chosen ) {
				// Dismissed.
				if ( ! chosen || ! chosen.value ) {
					return;
				}

				Media.apply( wrap, {
					url: chosen.value,
					id: chosen.value,
					filename: chosen.name || '',
					title: chosen.name || '',
				} );
			},
			function () {}
		);
	},

	/**
	 * Give a frame's uploader what the field says each upload carries
	 * (`data-upload-params`, a JSON object), before the frame first opens
	 * and makes its uploader from them.
	 *
	 * @param {Element} wrap  The field.
	 * @param {Object}  frame The media frame.
	 */
	uploadParams( wrap, frame ) {
		let params = null;

		try {
			params = JSON.parse( wrap.dataset.uploadParams || 'null' );
		} catch {
			params = null;
		}

		const view = frame && frame.uploader;

		if ( ! params || typeof params !== 'object' || ! view ) {
			return;
		}

		const options = view.options && view.options.uploader;

		if ( options ) {
			options.params = Object.assign( options.params || {}, params );
		}

		// Made already: a frame opened before.
		if ( view.uploader && typeof view.uploader.param === 'function' ) {
			view.uploader.param( params );
		}
	},

	/**
	 * Open the media frame.
	 *
	 * @param {Element} wrap The field.
	 */
	open( wrap ) {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}

		const frame = window.wp.media( {
			title: wrap.dataset.frameTitle,
			library: { type: wrap.dataset.mimeType || undefined },
			multiple: wrap.dataset.multiple ? 'add' : false,
			button: { text: wrap.dataset.chooseLabel },
		} );

		Media.uploadParams( wrap, frame );

		frame.on( 'select', function () {
			const chosen = frame.state().get( 'selection' ).toJSON();

			if ( wrap.dataset.multiple === 'rows' ) {
				Media.intoRows( wrap, chosen );

				return;
			}

			// One after another, where a field takes several: each is said
			// with a `change` of its own.
			chosen.forEach( ( one ) => Media.apply( wrap, one ) );
		} );

		frame.open();
	},

	/**
	 * Several files for a field in a repeater's row (`multiple` `rows`):
	 * the first is this row's, and each of the others gets a row of its
	 * own after it, the same field filled, until the repeater takes no
	 * more.
	 *
	 * @param {Element}  wrap   The field.
	 * @param {Object[]} chosen The files, as the media library gives them.
	 */
	intoRows( wrap, chosen ) {
		const row = wrap.closest( '.field-kit__repeater-row' );
		const list = row && row.parentElement.closest( '.field-kit__repeater' );
		const name =
			wrap.querySelector( '.field-kit__media-value' )?.name || '';
		const key = ( name.match( /(\[[^\]]+\])$/ ) || [] )[ 1 ];
		let after = row;

		chosen.forEach( ( attachment, at ) => {
			if ( 0 === at ) {
				Media.apply( wrap, attachment );

				return;
			}

			const added =
				list && key && after
					? Repeater.add(
							list,
							row.dataset.layout || '',
							after,
							null,
							true
						)
					: null;
			const into = added
				? Array.from(
						added.querySelectorAll( '.field-kit__media' )
					).find(
						( field ) =>
							field.closest( '.field-kit__repeater-row' ) ===
								added &&
							(
								field.querySelector( '.field-kit__media-value' )
									?.name || ''
							).endsWith( key )
					)
				: null;

			after = into ? added : null;

			if ( into ) {
				Media.apply( into, attachment );
			}
		} );
	},

	/**
	 * Write the choose button's words.
	 *
	 * Into its label where it has one: an image field's empty state draws
	 * a picture beside the words, and writing the whole button's text
	 * took the picture away the first time an image was chosen and
	 * removed again.
	 *
	 * @param {Element} button The button.
	 * @param {string}  text   What it says.
	 */
	label( button, text ) {
		const own = button.querySelector( '.field-kit__media-choose-label' );

		( own || button ).textContent = text;
	},

	/**
	 * Store and preview a selection.
	 *
	 * @param {Element} wrap       The field.
	 * @param {Object}  attachment Attachment data.
	 */
	apply( wrap, attachment ) {
		const input = wrap.querySelector( '.field-kit__media-value' );
		const preview = wrap.querySelector( '.field-kit__media-preview' );
		const clear = wrap.querySelector( '.field-kit__media-clear' );
		const filenameInput = wrap.querySelector(
			'input.field-kit__media-filename'
		);

		// file_url stores the URL; every other media field stores the id.
		input.value =
			wrap.dataset.returns === 'url' ? attachment.url : attachment.id;
		input.dataset.size = attachment.filesizeHumanReadable || '';
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		// `file` holds an attachment id, which is nothing to show anyone,
		// so a readonly input beside it carries the name.
		if ( filenameInput ) {
			filenameInput.value = attachment.filename || attachment.title || '';
		}

		// The button under a picture changes the picture.
		const chooser = wrap.querySelector( '.field-kit__media-choose' );

		if ( chooser && wrap.dataset.replaceLabel ) {
			Media.label( chooser, wrap.dataset.replaceLabel );
		}

		if ( preview ) {
			const sizes = attachment.sizes || {};
			const thumb = sizes.medium || sizes.thumbnail;

			preview.dataset.empty = 'false';
			preview.textContent = '';

			// Built, not written: the URL and alt text are whatever the
			// media library holds, and a string of markup is the one
			// place they must not be interpolated.
			if ( thumb ) {
				const image = document.createElement( 'img' );
				image.src = thumb.url;
				image.alt = attachment.alt || '';
				preview.appendChild( image );
			} else {
				const name = document.createElement( 'span' );
				name.className = 'field-kit__media-filename';
				preview.appendChild( name );
			}

			const filename = preview.querySelector(
				'.field-kit__media-filename'
			);

			if ( filename ) {
				filename.textContent =
					attachment.filename || attachment.title || '';
			}
		}

		if ( clear ) {
			clear.hidden = false;
		}

		wrap.dispatchEvent(
			new window.CustomEvent( 'field-kit:media-chosen', {
				bubbles: true,
				detail: { attachment },
			} )
		);
	},

	/**
	 * Clear a selection.
	 *
	 * @param {Element} wrap The field.
	 */
	clear( wrap ) {
		const input = wrap.querySelector( '.field-kit__media-value' );
		const preview = wrap.querySelector( '.field-kit__media-preview' );
		const clear = wrap.querySelector( '.field-kit__media-clear' );
		const choose = wrap.querySelector( '.field-kit__media-choose' );
		const filenameInput = wrap.querySelector(
			'input.field-kit__media-filename'
		);

		input.value = '';
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );

		if ( filenameInput ) {
			filenameInput.value = '';
		}

		// And with nothing chosen it goes back to offering to choose.
		if ( choose && wrap.dataset.replaceLabel && wrap.dataset.chooseLabel ) {
			Media.label( choose, wrap.dataset.chooseLabel );
		}

		if ( preview ) {
			preview.innerHTML = '';
			preview.dataset.empty = 'true';
		}

		if ( clear ) {
			clear.hidden = true;
		}

		// The button that was just used is now hidden, so focus has to go
		// somewhere deliberate rather than to the body.
		if ( choose ) {
			choose.focus();
		}
	},
};

export default Media;
