/**
 * The file uploader (SugarCommerce\Fields\Uploader): drop files on the box
 * -- or anywhere on its form, which lights up while something is dragged
 * over it -- paste them, or browse. Each file is a tile at once, its
 * picture from the file itself, with its progress while it goes, its error
 * when it cannot, and a button to take it off. What can be checked here
 * (type, size, how many) is, to save a wasted upload; the server checks
 * again.
 *
 * Each copy of the kit publishes into its own registry entry, keyed by the
 * handle it was enqueued under -- which is the value of the boxes it draws,
 * `data-sugarcommerce-uploader="{handle}"` -- so two plugins' copies on one
 * page never share a global:
 *
 *     const kit = window.SugarCommerceFields[ box.dataset.sugarcommerceUploader ];
 *     const uploader = kit.uploader.get( box );
 *
 * An uploader's API: the files waiting (`files()`), `upload( { url, field,
 * data, headers, identify } )`, `addExisting( [ { id, url, name } ] )` and
 * `reset()`. It fires `sugarcommerce-uploader:change` and, when a file
 * already there is taken off, `sugarcommerce-uploader:remove` with its `id`.
 * Uploaders added to the page later are set up with `kit.uploader.init( root )`.
 *
 * A classic script, built (assets/build/uploader.js) so that it shares the
 * kit's fill(); it reads no configuration: its words and its icon are on
 * the element.
 */

import { fill } from './lib/fill';

( function () {
	const instances = new WeakMap();

	// The handle it was enqueued under (Uploader::id()), which is this copy
	// of the kit's: the key of its registry entry and the value of the
	// boxes it draws.
	const script = document.currentScript;
	const build =
		script && script.id
			? script.id.replace( /-js$/, '' )
			: 'sugarcommerce-uploader';

	/**
	 * Whether a file is one of the types taken.
	 *
	 * @param {File}     file   The file.
	 * @param {string[]} accept MIME types; none for any.
	 * @return {boolean} Taken.
	 */
	const accepted = ( file, accept ) =>
		! accept.length ||
		accept.some( ( type ) =>
			type.endsWith( '/*' )
				? file.type.startsWith( type.slice( 0, -1 ) )
				: file.type === type
		);

	/**
	 * Set one uploader up.
	 *
	 * @param {HTMLElement} root The `[data-sugarcommerce-uploader]` element.
	 * @return {Object} Its API.
	 */
	function create( root ) {
		const input = root.querySelector(
			'[data-sugarcommerce-uploader-input]'
		);
		const zone = root.querySelector( '[data-sugarcommerce-uploader-zone]' );
		const browse = root.querySelector(
			'[data-sugarcommerce-uploader-browse]'
		);
		const tiles = root.querySelector(
			'[data-sugarcommerce-uploader-tiles]'
		);
		const count = root.querySelector(
			'[data-sugarcommerce-uploader-count]'
		);
		const status = root.querySelector(
			'[data-sugarcommerce-uploader-status]'
		);
		const hint = root.querySelector( '.sugarcommerce-uploader__hint' );
		const hintText = hint ? hint.textContent : '';
		const form = root.closest( 'form' ) || root;
		const max = Math.max( 1, Number( root.dataset.maxFiles || 1 ) );
		const maxSize = Number( root.dataset.maxSize || 0 );
		const accept = String( root.dataset.accept || '' )
			.split( ',' )
			.map( ( type ) => type.trim() )
			.filter( Boolean );
		const removeIcon = root.dataset.removeIcon || '×';
		let messages = {};

		try {
			messages = JSON.parse( root.dataset.messages || '{}' );
		} catch {
			messages = {};
		}

		// Every tile: `file` (waiting or sent), or `id` for one already there.
		let items = [];
		let depth = 0;

		root.classList.add( 'is-ready' );
		input.hidden = true;

		const say = ( text ) => {
			status.textContent = '';
			window.setTimeout( () => ( status.textContent = text ), 50 );
		};

		const good = () => items.filter( ( item ) => ! item.error );

		const changed = () => {
			const n = good().length;

			count.textContent = items.length
				? fill( messages.count, n, max )
				: '';
			root.classList.toggle( 'is-full', n >= max );
			browse.disabled = n >= max;
			root.dispatchEvent(
				new CustomEvent( 'sugarcommerce-uploader:change', {
					detail: { files: api.files() },
				} )
			);
		};

		const draw = ( item ) => {
			const tile = document.createElement( 'li' );
			const picture = document.createElement( 'span' );
			const remove = document.createElement( 'button' );
			const progress = document.createElement( 'span' );
			const error = document.createElement( 'span' );
			const name = item.name || ( item.file && item.file.name ) || '';

			tile.className = 'sugarcommerce-uploader__tile';
			picture.className = 'sugarcommerce-uploader__picture';
			progress.className = 'sugarcommerce-uploader__progress';
			progress.setAttribute( 'aria-hidden', 'true' );
			error.className = 'sugarcommerce-uploader__error';
			remove.type = 'button';
			// Its own colours, not a theme's painted button's.
			remove.className =
				'sugarcommerce-uploader__remove has-text-color has-background';
			remove.setAttribute( 'aria-label', fill( messages.remove, name ) );
			remove.innerHTML = removeIcon;

			const url =
				item.url ||
				( item.file && item.file.type.startsWith( 'image/' )
					? URL.createObjectURL( item.file )
					: '' );

			if ( url ) {
				const image = document.createElement( 'img' );

				image.src = url;
				image.alt = '';
				picture.append( image );
				item.preview = item.file ? url : '';
			} else {
				picture.textContent = name.split( '.' ).pop().toUpperCase();
			}

			tile.title = name;
			tile.append( picture, progress, error, remove );
			tiles.append( tile );
			item.tile = tile;

			remove.addEventListener( 'click', () => {
				items = items.filter( ( other ) => other !== item );
				tile.remove();

				if ( item.preview ) {
					URL.revokeObjectURL( item.preview );
				}

				if ( item.id ) {
					root.dispatchEvent(
						new CustomEvent( 'sugarcommerce-uploader:remove', {
							detail: { id: item.id },
						} )
					);
				}

				say( fill( messages.removed, name ) );
				changed();
				browse.focus();
			} );

			if ( item.error ) {
				fail( item, item.error );
			}
		};

		const fail = ( item, reason ) => {
			item.error = reason;
			item.tile.classList.remove( 'is-uploading' );
			item.tile.classList.add( 'is-error' );
			item.tile.querySelector(
				'.sugarcommerce-uploader__error'
			).textContent = reason;
			say( ( item.file ? item.file.name + ': ' : '' ) + reason );
		};

		const add = ( files ) => {
			let room = max - good().length;

			[ ...files ].forEach( ( file ) => {
				const item = { file };

				if ( ! accepted( file, accept ) ) {
					item.error = messages.wrong;
				} else if ( maxSize && file.size > maxSize ) {
					item.error = messages.too_big;
				} else if ( room < 1 ) {
					item.error = messages.too_many;
				} else {
					room--;
				}

				items.push( item );
				draw( item );
			} );

			changed();

			if ( root.dataset.endpoint ) {
				api.upload( { url: root.dataset.endpoint } );
			}
		};

		browse.addEventListener( 'click', () => input.click() );
		input.addEventListener( 'change', () => {
			add( input.files || [] );
			input.value = '';
		} );

		// Dragging a file anywhere over the form lights it up; dropping it
		// there adds it.
		const hasFiles = ( event ) =>
			[ ...( event.dataTransfer?.types || [] ) ].includes( 'Files' );

		const dragging = ( on ) => {
			form.classList.toggle( 'sugarcommerce-uploader-dragging', on );
			root.classList.toggle( 'is-dragging', on );

			if ( hint && messages.drop ) {
				hint.textContent = on ? messages.drop : hintText;
			}
		};

		form.addEventListener( 'dragenter', ( event ) => {
			if ( hasFiles( event ) ) {
				depth++;
				dragging( true );
			}
		} );
		form.addEventListener( 'dragleave', ( event ) => {
			if ( hasFiles( event ) && --depth <= 0 ) {
				depth = 0;
				dragging( false );
			}
		} );
		form.addEventListener( 'dragover', ( event ) => {
			if ( hasFiles( event ) ) {
				event.preventDefault();
			}
		} );
		form.addEventListener( 'drop', ( event ) => {
			if ( ! hasFiles( event ) ) {
				return;
			}

			event.preventDefault();
			depth = 0;
			dragging( false );
			add( event.dataTransfer.files );
		} );

		// Pasted into the form: a screenshot, a copied picture.
		form.addEventListener( 'paste', ( event ) => {
			const files = [ ...( event.clipboardData?.files || [] ) ];

			if ( files.length ) {
				event.preventDefault();
				add( files );
			}
		} );

		zone.addEventListener( 'click', ( event ) => {
			if ( event.target === zone || event.target.closest( 'p, svg' ) ) {
				input.click();
			}
		} );

		const send = ( item, { url, field, data, headers, identify } ) =>
			new Promise( ( resolve ) => {
				const request = new window.XMLHttpRequest();
				const body = new window.FormData();

				body.append( field || root.dataset.field || 'file', item.file );
				Object.entries( data || {} ).forEach( ( [ key, value ] ) =>
					body.append( key, value )
				);

				item.tile.classList.add( 'is-uploading' );
				item.tile.style.setProperty( '--progress', '0' );
				say( fill( messages.uploading, item.file.name ) );

				request.open( 'POST', url );
				request.withCredentials = true;
				Object.entries( headers || {} ).forEach( ( [ key, value ] ) =>
					request.setRequestHeader( key, value )
				);
				request.upload.addEventListener( 'progress', ( event ) => {
					if ( event.lengthComputable ) {
						item.tile.style.setProperty(
							'--progress',
							String(
								Math.round(
									( event.loaded / event.total ) * 100
								)
							)
						);
					}
				} );
				request.addEventListener( 'loadend', () => {
					let answer = {};

					try {
						answer = JSON.parse( request.responseText || '{}' );
					} catch {
						answer = {};
					}

					item.tile.classList.remove( 'is-uploading' );

					if ( request.status >= 200 && request.status < 300 ) {
						item.sent = true;
						item.id = identify ? identify( answer ) : answer.id;
						item.tile.classList.add( 'is-done' );
						say( fill( messages.done, item.file.name ) );
					} else {
						fail( item, answer.message || messages.failed );
					}

					changed();
					resolve( { file: item.file, ok: !! item.sent, answer } );
				} );
				request.send( body );
			} );

		const api = {
			element: root,
			files: () =>
				items
					.filter(
						( item ) => item.file && ! item.error && ! item.sent
					)
					.map( ( item ) => item.file ),
			async upload( options = {} ) {
				const results = [];

				for ( const item of items.filter(
					( one ) => one.file && ! one.error && ! one.sent
				) ) {
					results.push( await send( item, options ) );
				}

				return results;
			},
			addExisting( files ) {
				( files || [] ).forEach( ( file ) => {
					const item = {
						id: file.id,
						url: file.url,
						name: file.name || '',
						sent: true,
					};

					items.push( item );
					draw( item );
					item.tile.classList.add( 'is-done' );
				} );
				changed();
			},
			reset() {
				items.forEach( ( item ) => {
					item.tile.remove();

					if ( item.preview ) {
						URL.revokeObjectURL( item.preview );
					}
				} );
				items = [];
				changed();
			},
		};

		try {
			api.addExisting( JSON.parse( root.dataset.existing || '[]' ) );
		} catch {
			changed();
		}

		return api;
	}

	// This copy's own uploaders: those drawn with its handle, so another
	// plugin's copy of the kit on the same page sets up its own and not
	// these.
	const mine = `[data-sugarcommerce-uploader="${ build }"]`;
	const api = {
		init( scope = document ) {
			scope.querySelectorAll( mine ).forEach( ( root ) => {
				if ( ! instances.has( root ) ) {
					instances.set( root, create( root ) );
				}
			} );
		},
		get( root ) {
			if ( root && root.matches( mine ) && ! instances.has( root ) ) {
				instances.set( root, create( root ) );
			}

			return root ? instances.get( root ) : undefined;
		},
	};

	window.SugarCommerceFields = window.SugarCommerceFields || {};
	window.SugarCommerceFields[ build ] =
		window.SugarCommerceFields[ build ] || {};
	window.SugarCommerceFields[ build ].uploader = api;

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', () => api.init() );
	} else {
		api.init();
	}
} )();
