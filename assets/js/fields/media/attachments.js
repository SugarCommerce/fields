/**
 * Attachments: a list of files drawn as tiles (AttachmentsType).
 *
 * The list is a repeater -- one hidden input holding a path to a row, rows
 * reordered and removed by the repeater -- and the server draws each row as
 * a tile. This adds the buttons' work under the list, the input a link is
 * typed into and the menu on a tile, and all any of it ever does is write a
 * path into a row's input and draw the tile for it, by the rules the server
 * handed over on the bar (`data-attachments`).
 *
 * A plugin that keeps more about a file than its path -- a name for buyers,
 * a box under a PDF -- listens for `change` on a tile's path input
 * (`.field-kit__attachment-path`), which is sent whenever a tile is given
 * another file.
 */

import { bound, mine, ours } from '../../lib/dom';
import Repeater from '../structure/repeater';

// The tile a picker was opened to replace. Asked for just before the
// picker's button is pressed and taken up as it is, so a press that came
// from "Add file" itself always starts with nothing to replace.
let pendingReplace = null;
let replacing = null;

// The menu that is open, if one is, and the tile it belongs to.
let openMenu = null;

/**
 * Make an element.
 *
 * @param {string} tag       The tag.
 * @param {string} className Its class.
 * @param {string} text      Its text, if it has any.
 * @return {Element} The element.
 */
function make( tag, className, text ) {
	const element = document.createElement( tag );

	element.className = className;

	if ( tag === 'button' ) {
		element.type = 'button';
	}

	if ( text ) {
		element.textContent = text;
	}

	return element;
}

/**
 * A list's rules, from its bar.
 *
 * @param {Element} wrap The list.
 * @return {Object} kinds, icons, locations, media, paths, protocols, sources, strings.
 */
function settings( wrap ) {
	if ( wrap.fkAttachments ) {
		return wrap.fkAttachments;
	}

	const bar = Repeater.own( wrap, '.field-kit__attachments-bar' );
	let parsed = {};

	try {
		parsed = JSON.parse( ( bar && bar.dataset.attachments ) || '{}' );
	} catch {
		parsed = {};
	}

	wrap.fkAttachments = Object.assign(
		{
			kinds: {},
			icons: {},
			locations: {},
			media: '',
			paths: false,
			protocols: [],
			sources: {},
			strings: {},
		},
		parsed
	);

	return wrap.fkAttachments;
}

/**
 * The list a part of the page belongs to.
 *
 * @param {Element} element Anything inside it.
 * @return {Element|null} The list.
 */
function listOf( element ) {
	const wrap = element.closest( '.field-kit__attachments' );

	// Another copy of the kit's list is that copy's to drive.
	return wrap && mine( wrap ) ? wrap : null;
}

/* ----------------------------------------------------------------------
 * What a path says about a file: the server's rules, for a file that has
 * not been there yet.
 * ------------------------------------------------------------------- */

/**
 * The scheme a value starts with, in lower case; '' for none.
 *
 * @param {string} path The value.
 * @return {string} The scheme.
 */
function schemeOf( path ) {
	const scheme = /^([a-z][a-z0-9+.-]*):/i.exec( path );

	return scheme ? scheme[ 1 ].toLowerCase() : '';
}

/**
 * What a file is called: the last part of where it is.
 *
 * @param {string} path    The path.
 * @param {Object} strings The list's words.
 * @return {string} The name.
 */
export function nameOf( path, strings ) {
	const last = path
		.replace( /[?#].*$/, '' )
		.split( '/' )
		.pop();
	let name = last;

	try {
		name = decodeURIComponent( last );
	} catch {
		// A stray % that is not an escape. The name as written will do.
	}

	return name || ( strings && strings.download ) || '';
}

/**
 * A name in the part that may be cut short and the part that is kept.
 *
 * @param {string} name The name.
 * @return {string[]} The two parts.
 */
export function splitName( name ) {
	const chars = Array.from( name );
	const dot = chars.lastIndexOf( '.' );
	let keep = dot > 0 && chars.length - dot <= 9 ? chars.length - dot : 0;

	if ( ! keep && chars.length > 12 ) {
		keep = 6;
	}

	return [
		chars.slice( 0, chars.length - keep ).join( '' ),
		keep ? chars.slice( -keep ).join( '' ) : '',
	];
}

/**
 * What kind of file a name suggests.
 *
 * @param {string} name  The name.
 * @param {Object} kinds Extensions by kind.
 * @return {string} A kind, or "file".
 */
export function kindOf( name, kinds ) {
	const dot = name.lastIndexOf( '.' );
	const extension = dot > 0 ? name.slice( dot + 1 ).toLowerCase() : '';

	return (
		Object.keys( kinds || {} ).filter( function ( kind ) {
			return extension && kinds[ kind ].indexOf( extension ) !== -1;
		} )[ 0 ] || 'file'
	);
}

/**
 * Where a path says its file is kept.
 *
 * @param {string} path      The path.
 * @param {Object} locations The list's locations, in order.
 * @return {string} A location, or "link".
 */
export function locationOf( path, locations ) {
	const bare = function ( url ) {
		return url.replace( /^https?:\/\//i, '' );
	};
	const plain = ! schemeOf( path );

	return (
		Object.keys( locations || {} ).filter( function ( id ) {
			const location = locations[ id ];

			return (
				( location.prefixes || [] ).some( function ( prefix ) {
					return bare( path ).indexOf( bare( prefix ) ) === 0;
				} ) ||
				( plain && location.plain )
			);
		} )[ 0 ] || 'link'
	);
}

/**
 * Whether something typed could be where a file is.
 *
 * @param {string} path  What was typed.
 * @param {Object} rules The list's rules.
 * @return {boolean} A link, an address in one of its schemes, or a plain
 *                   path where those are taken.
 */
export function isPath( path, rules ) {
	if ( ! path ) {
		return false;
	}

	const scheme = schemeOf( path );

	if ( ! scheme ) {
		return !! rules.paths;
	}

	if ( scheme === 'http' || scheme === 'https' ) {
		return /^https?:\/\/[^/\s]+/i.test( path );
	}

	// Somewhere and something there, or it is not a file.
	return (
		( rules.protocols || [] ).indexOf( scheme ) !== -1 &&
		new RegExp( '^' + scheme + ':\\/\\/[^/]+\\/.+', 'i' ).test( path )
	);
}

/* ----------------------------------------------------------------------
 * Tiles.
 * ------------------------------------------------------------------- */

/**
 * A row's tile.
 *
 * @param {Element} row The row.
 * @return {Element|null} The tile.
 */
function tileOf( row ) {
	return row.querySelector( '.field-kit__attachment' );
}

/**
 * Name a row's controls after its file.
 *
 * The repeater calls them "Remove -- Row 2 of 3", which is true and says
 * nothing about which file is about to go.
 *
 * @param {Element} wrap The list.
 * @param {Element} row  The row.
 */
function label( wrap, row ) {
	const tile = tileOf( row );

	if ( ! tile ) {
		return;
	}

	const strings = settings( wrap ).strings;
	const name = tile.dataset.name || '';
	const remove = row.querySelector( '.field-kit__repeater-remove' );
	const handle = row.querySelector( '.field-kit__repeater-handle' );
	const body = tile.querySelector( '.field-kit__attachment-body' );

	if ( remove ) {
		remove.setAttribute(
			'aria-label',
			( strings.remove || 'Remove %s' ).replace( '%s', name )
		);
	}

	if ( handle ) {
		// The repeater rewrites the handle's name from this template every
		// time the order changes, so the file's name goes in the template
		// and survives a move.
		const template = (
			strings.reorder || 'Reorder %s, {position} of {total}'
		).replace( '%s', name );
		const rows = Array.from( row.parentNode.children );

		handle.dataset.labelTemplate = template;
		handle.setAttribute(
			'aria-label',
			template
				.replace( '{position}', String( rows.indexOf( row ) + 1 ) )
				.replace( '{total}', String( rows.length ) )
		);
	}

	if ( body ) {
		// Said after the tile's own text rather than instead of it: the
		// name and the size are what the button is, this is what pressing
		// it does.
		body.setAttribute(
			'aria-description',
			( strings.change || 'Change %s' ).replace( '%s', name )
		);
	}
}

/**
 * Draw a row's tile for a path, and put the path in its input.
 *
 * @param {Element} wrap The list.
 * @param {Element} row  The row.
 * @param {string}  path The path.
 */
function fill( wrap, row, path ) {
	const rules = settings( wrap );
	const tile = tileOf( row );
	const input = tile.querySelector( '.field-kit__attachment-path' );
	const name = nameOf( path, rules.strings );
	const parts = splitName( name );
	const kind = kindOf( name, rules.kinds );
	const source = locationOf( path, rules.locations );
	const location = rules.locations[ source ] || {};
	const icon = tile.querySelector( '.field-kit__attachment-icon' );

	tile.dataset.name = name;
	tile.dataset.kind = kind;
	tile.dataset.source = source;

	tile.querySelector( '.field-kit__attachment-body' ).title = name;
	tile.querySelector( '.field-kit__attachment-name-start' ).textContent =
		parts[ 0 ];
	tile.querySelector( '.field-kit__attachment-name-end' ).textContent =
		parts[ 1 ];

	// The size is the server's to find out, when the form is saved. Until
	// then the tile says where the file is kept.
	tile.querySelector( '.field-kit__attachment-meta' ).textContent =
		location.label || '';

	icon.textContent = '';

	if ( kind === 'image' && location.pictures ) {
		const image = document.createElement( 'img' );

		image.src = path;
		image.alt = '';
		icon.appendChild( image );
	} else {
		// The icon as the server drew it, from the icon sets and never from
		// anything typed.
		icon.insertAdjacentHTML(
			'beforeend',
			rules.icons[ kind ] || rules.icons.file || ''
		);
	}

	label( wrap, row );

	input.value = path;

	// Both: a panel listens for one to mark itself changed, and anything
	// watching the field listens for the other.
	input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

/**
 * The row already holding a path, if the list has one.
 *
 * @param {Element} wrap The list.
 * @param {string}  path The path.
 * @return {Element|null} The row.
 */
function rowFor( wrap, path ) {
	const list = Repeater.own( wrap, '.field-kit__repeater-rows' );

	return (
		Array.from( list ? list.children : [] ).filter( function ( row ) {
			const input = row.querySelector( '.field-kit__attachment-path' );

			return input && input.value === path;
		} )[ 0 ] || null
	);
}

/**
 * Add a file to a list.
 *
 * @param {Element} wrap The list.
 * @param {string}  path Where the file is.
 * @return {Element|null} Its row, or the row that already had it.
 */
function add( wrap, path ) {
	const list = Repeater.own( wrap, '.field-kit__repeater-rows' );

	if ( ! list ) {
		return null;
	}

	// The same file twice in one list is one file, and the save would make
	// it one anyway. Better to point at the tile that is there.
	const existing = rowFor( wrap, path );

	if ( existing ) {
		return existing;
	}

	const before = list.children.length;

	// The repeater's own way of adding a row, so the new one is numbered,
	// bound and announced like any other.
	Repeater.add( wrap );

	if ( list.children.length === before ) {
		return null;
	}

	const row = list.lastElementChild;

	fill( wrap, row, path );

	return row;
}

/**
 * Put focus on a row's tile.
 *
 * @param {Element|null} row The row.
 */
function focusTile( row ) {
	const body = row && row.querySelector( '.field-kit__attachment-body' );

	if ( body ) {
		body.focus();
	}
}

/* ----------------------------------------------------------------------
 * The inline input: one for a new link, and the same one for changing
 * where a tile points.
 * ------------------------------------------------------------------- */

/**
 * Build the input and its two buttons.
 *
 * @param {Element}                wrap             The list.
 * @param {Object}                 options          What it is for.
 * @param {string}                 options.value    What it starts with.
 * @param {string}                 options.submit   What the button that accepts it says.
 * @param {(path: string) => void} options.onSubmit Called with the path.
 * @param {() => void}             options.onCancel Called when it is abandoned.
 * @return {Element} The editor.
 */
function editor( wrap, options ) {
	const rules = settings( wrap );
	const strings = rules.strings;
	const form = make( 'div', 'field-kit__attachments-editor' );
	const line = make( 'div', 'field-kit__attachments-editor-line' );
	const input = make( 'input', 'field-kit__attachments-editor-input' );
	const submit = make(
		'button',
		'button field-kit__attachments-editor-submit',
		options.submit
	);
	const cancel = make(
		'button',
		'button-link field-kit__attachments-editor-cancel',
		strings.cancel || 'Cancel'
	);
	const error = make( 'p', 'field-kit__attachments-editor-error' );

	// Text, not url: an address in another scheme and a plain path are both
	// things a url input calls invalid.
	input.type = 'text';
	input.value = options.value || '';
	input.placeholder = strings.placeholder || '';
	input.spellcheck = false;
	input.autocomplete = 'off';
	input.setAttribute( 'aria-label', strings.inputLabel || '' );

	error.setAttribute( 'role', 'alert' );
	error.hidden = true;

	const accept = function () {
		const path = input.value.trim();

		if ( ! isPath( path, rules ) ) {
			error.textContent = strings.invalid || '';
			error.hidden = false;
			input.setAttribute( 'aria-invalid', 'true' );
			input.focus();

			return;
		}

		options.onSubmit( path );
	};

	input.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' ) {
			// Or the form is submitted with the link still in the box.
			event.preventDefault();
			event.stopPropagation();
			accept();
		}

		if ( event.key === 'Escape' ) {
			// Stopped here: Escape further up closes a whole panel.
			event.preventDefault();
			event.stopPropagation();
			options.onCancel();
		}
	} );

	// Typing into this box is not a change to the form. Nothing has been
	// added until it is accepted, and the row says so itself then.
	[ 'input', 'change' ].forEach( function ( type ) {
		input.addEventListener( type, function ( event ) {
			event.stopPropagation();
		} );
	} );

	submit.addEventListener( 'click', accept );
	cancel.addEventListener( 'click', options.onCancel );

	line.appendChild( input );
	line.appendChild( submit );
	line.appendChild( cancel );
	form.appendChild( line );
	form.appendChild( error );

	return form;
}

/**
 * Show the input under the list, for a new link.
 *
 * @param {Element} wrap The list.
 */
function openInsert( wrap ) {
	const bar = Repeater.own( wrap, '.field-kit__attachments-bar' );

	if ( ! bar || bar.querySelector( '.field-kit__attachments-editor' ) ) {
		return;
	}

	const strings = settings( wrap ).strings;
	const buttons = bar.querySelector( '.field-kit__attachments-buttons' );
	const opener = bar.querySelector( '.field-kit__attachments-insert' );

	const close = function () {
		form.remove();
		buttons.hidden = false;
		opener.setAttribute( 'aria-expanded', 'false' );
	};

	const form = editor( wrap, {
		value: '',
		submit: strings.addPath || 'Add',
		onSubmit( path ) {
			close();
			focusTile( add( wrap, path ) );
		},
		onCancel() {
			close();
			opener.focus();
		},
	} );

	buttons.hidden = true;
	opener.setAttribute( 'aria-expanded', 'true' );
	bar.appendChild( form );
	form.querySelector( 'input' ).focus();
}

/**
 * Turn a tile into the input, to change where it points.
 *
 * @param {Element} row The tile's row.
 */
function openEdit( row ) {
	if ( row.classList.contains( 'is-editing' ) ) {
		return;
	}

	const wrap = listOf( row );
	const input = row.querySelector( '.field-kit__attachment-path' );

	const close = function () {
		form.remove();
		row.classList.remove( 'is-editing' );
		focusTile( row );
	};

	const form = editor( wrap, {
		value: input.value,
		submit: settings( wrap ).strings.savePath || 'Save',
		onSubmit( path ) {
			if ( path !== input.value ) {
				fill( wrap, row, path );
			}

			close();
		},
		onCancel: close,
	} );

	row.classList.add( 'is-editing' );
	row.appendChild( form );

	const box = form.querySelector( 'input' );

	box.focus();
	box.select();
}

/* ----------------------------------------------------------------------
 * The menu on a tile that came from a picker.
 * ------------------------------------------------------------------- */

/**
 * Close the open menu.
 *
 * @param {boolean} refocus Whether focus goes back to the tile.
 */
function closeMenu( refocus ) {
	if ( ! openMenu ) {
		return;
	}

	const row = openMenu.row;

	openMenu.menu.remove();
	openMenu.body.setAttribute( 'aria-expanded', 'false' );
	row.classList.remove( 'has-menu' );
	openMenu = null;

	if ( refocus ) {
		focusTile( row );
	}
}

/**
 * The button that could have picked a tile's file, if one could: the media
 * library's for a file kept where its files are, and a source's for an
 * address in one of the source's schemes. A path typed by hand has none.
 *
 * @param {Element} row The tile's row.
 * @return {Element|null} The button.
 */
function pickerFor( row ) {
	const wrap = listOf( row );
	const rules = settings( wrap );
	const tile = tileOf( row );

	if ( rules.media && tile.dataset.source === rules.media ) {
		return Repeater.own(
			wrap,
			'.field-kit__attachments-picker .field-kit__media-choose'
		);
	}

	const scheme = schemeOf(
		tile.querySelector( '.field-kit__attachment-path' ).value
	);

	const registry = window.sugarcommerceFileSources || {};
	const id = Object.keys( rules.sources ).filter( function ( key ) {
		return (
			scheme &&
			rules.sources[ key ].indexOf( scheme ) !== -1 &&
			registry[ key ] &&
			typeof registry[ key ].pick === 'function'
		);
	} )[ 0 ];

	return id
		? Repeater.own(
				wrap,
				'.field-kit__attachments-picker .field-kit__media-source[data-source="' +
					window.CSS.escape( id ) +
					'"]'
			)
		: null;
}

/**
 * Open the picker to replace a tile's file, where it stands.
 *
 * @param {Element} row The tile's row.
 */
function replace( row ) {
	const picker = pickerFor( row );

	if ( picker ) {
		pendingReplace = row;
		picker.click();
	}
}

/**
 * Open the menu on a tile.
 *
 * @param {Element} row The tile's row.
 */
function showMenu( row ) {
	closeMenu( false );

	const strings = settings( listOf( row ) ).strings;
	const body = row.querySelector( '.field-kit__attachment-body' );
	const menu = make( 'div', 'field-kit__attachments-menu' );
	const items = [
		[ strings.replace || 'Replace…', replace ],
		[ strings.editPath || 'Edit link', openEdit ],
	].map( function ( entry ) {
		const item = make(
			'button',
			'field-kit__attachments-menu-item',
			entry[ 0 ]
		);

		item.setAttribute( 'role', 'menuitem' );
		item.addEventListener( 'click', function () {
			closeMenu( false );
			entry[ 1 ]( row );
		} );
		menu.appendChild( item );

		return item;
	} );

	menu.setAttribute( 'role', 'menu' );
	menu.setAttribute( 'aria-label', body.title );

	menu.addEventListener( 'keydown', function ( event ) {
		const at = items.indexOf( menu.ownerDocument.activeElement );

		if ( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
			event.preventDefault();

			const step = event.key === 'ArrowDown' ? 1 : -1;

			items[ ( at + step + items.length ) % items.length ].focus();
		}

		if ( event.key === 'Escape' ) {
			// Stopped here: Escape further up closes a whole panel.
			event.preventDefault();
			event.stopPropagation();
			closeMenu( true );
		}

		if ( event.key === 'Tab' ) {
			closeMenu( false );
		}
	} );

	row.classList.add( 'has-menu' );
	row.appendChild( menu );
	body.setAttribute( 'aria-expanded', 'true' );
	openMenu = { menu, row, body };
	items[ 0 ].focus();
}

/**
 * What pressing a tile does.
 *
 * A file that was typed in is changed by typing. One that was picked can be
 * picked again, so it is asked which -- but only where there is a picker
 * that could have chosen it.
 *
 * @param {Element} row The tile's row.
 */
function activate( row ) {
	if ( openMenu && openMenu.row === row ) {
		closeMenu( true );

		return;
	}

	if ( pickerFor( row ) ) {
		showMenu( row );
	} else {
		closeMenu( false );
		openEdit( row );
	}
}

/**
 * The row a pressed part of a tile belongs to.
 *
 * @param {Element} element Something that was pressed.
 * @param {string}  part    The part being asked about.
 * @return {Element|null} The row.
 */
function rowOf( element, part ) {
	const hit = element.closest && element.closest( part );

	return hit && listOf( hit )
		? hit.closest( '.field-kit__repeater-row' )
		: null;
}

/**
 * Listen on the document, once.
 */
function listen() {
	document.addEventListener(
		'click',
		function ( event ) {
			if (
				event.target.closest &&
				event.target.closest(
					'.field-kit__attachments-picker .field-kit__media-choose, .field-kit__attachments-picker .field-kit__media-source'
				)
			) {
				replacing = pendingReplace;
				pendingReplace = null;
			}
		},
		// Capture, so this runs before the picker opens its window.
		true
	);

	document.addEventListener( 'click', function ( event ) {
		if ( ! event.target.closest ) {
			return;
		}

		const insert = event.target.closest( '.field-kit__attachments-insert' );

		if ( insert && listOf( insert ) ) {
			openInsert( listOf( insert ) );

			return;
		}

		const pressed = rowOf( event.target, '.field-kit__attachment-body' );

		if ( pressed ) {
			activate( pressed );

			return;
		}

		// The repeater has taken the row out by now -- which is why this
		// asks the path the press travelled rather than the button, no
		// longer inside anything -- and sends focus to its own add button
		// when no rows are left. A list of attachments has none.
		const path = event.composedPath();
		const within = function ( name ) {
			return path.filter( function ( element ) {
				return element.classList && element.classList.contains( name );
			} )[ 0 ];
		};
		const wrap = within( 'field-kit__attachments' );

		if ( wrap && mine( wrap ) && within( 'field-kit__repeater-remove' ) ) {
			const rows = Repeater.own( wrap, '.field-kit__repeater-rows' );

			if ( rows && ! rows.children.length ) {
				Repeater.own(
					wrap,
					'.field-kit__attachments-picker .field-kit__media-choose'
				).focus();
			}
		}
	} );

	// A press anywhere else puts the menu away.
	document.addEventListener( 'pointerdown', function ( event ) {
		if ( openMenu && ! openMenu.row.contains( event.target ) ) {
			closeMenu( false );
		}

		// The repeater will not start a drag from a button, so that pressing
		// one still presses it -- and a tile is a button from edge to edge. A
		// press that turns into a drag never becomes a click, so the tile can
		// be both.
		const row = rowOf( event.target, '.field-kit__attachment-body' );

		if ( row && ! row.classList.contains( 'is-editing' ) ) {
			row.draggable = true;
		}
	} );

	// What a picker chose. It arrives as the value of the bar's own input,
	// from the media library and from a source alike.
	document.addEventListener( 'change', function ( event ) {
		const input = event.target;

		if (
			! input.matches ||
			! input.matches(
				'.field-kit__attachments-picker .field-kit__media-value'
			)
		) {
			return;
		}

		const path = input.value;
		const wrap = listOf( input );

		input.value = '';

		if ( ! path || ! wrap ) {
			return;
		}

		if ( replacing && wrap.contains( replacing ) ) {
			const row = replacing;

			// Only the first of several replaces the tile; the rest are
			// simply more files.
			replacing = null;

			const same = rowFor( wrap, path );

			if ( ! same || same === row ) {
				fill( wrap, row, path );
			}

			focusTile( same || row );

			return;
		}

		focusTile( add( wrap, path ) );
	} );
}

const Attachments = {
	/**
	 * Name every list's rows after their files.
	 *
	 * @param {Element|Document} root Where to look.
	 */
	init( root ) {
		if ( ! bound( document, 'attachments' ) ) {
			listen();
		}

		ours( root, '.field-kit__attachments' ).forEach( function ( wrap ) {
			if ( wrap.dataset.fkAttachments ) {
				return;
			}

			wrap.dataset.fkAttachments = '1';

			const list = Repeater.own( wrap, '.field-kit__repeater-rows' );

			Array.from( list ? list.children : [] ).forEach( function ( row ) {
				label( wrap, row );
			} );
		} );
	},

	add,
	fill,
};

export default Attachments;
