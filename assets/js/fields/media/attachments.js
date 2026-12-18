/**
 * Attachments: a list of files drawn as what they are (AttachmentsType).
 *
 * The list is a repeater -- one hidden input holding a path to a row, rows
 * reordered and removed by the repeater -- and the server draws each row.
 * This adds to it: a file chosen in the media library or a file source, and
 * files dropped on the list, uploaded one after another as that window
 * uploads them (upload.js). Each becomes a row drawn by the rules the server
 * handed over on the bar (`data-attachments`). Where files may be renamed,
 * the box a name is written in. The checkboxes under a file
 * (`checkboxes`), each shown only under a file of a kind it is offered for.
 * And, where a file is one thing on every list of the form (`shared`), its
 * name and boxes kept the same in each.
 *
 * A plugin that keeps more about a file than its path listens for `change`
 * on a row's path input (`.field-kit__attachment-path`), which is sent when
 * a row is given its file, and for `input` on its name
 * (`.field-kit__attachment-label`).
 */

// `fill` here is a row's; a sentence's is `filled`.
import { fill as filled } from '../../lib/config';
import { announce, bound, mine, ours } from '../../lib/dom';
import Repeater from '../structure/repeater';
import { canUpload, tooLarge, upload } from './upload';

// The names being written, and what each was before, for Escape.
const renaming = new WeakMap();

/**
 * A list's rules, from its bar.
 *
 * @param {Element} wrap The list.
 * @return {Object} kinds, icons, locations, strings.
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

/* ----------------------------------------------------------------------
 * Rows.
 * ------------------------------------------------------------------- */

/**
 * The file a row draws.
 *
 * @param {Element} row The row.
 * @return {Element|null} It.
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
	const pencil = tile.querySelector( '.field-kit__attachment-rename' );

	if ( remove ) {
		remove.setAttribute(
			'aria-label',
			filled( strings.remove || 'Remove %s', name )
		);
	}

	if ( pencil ) {
		pencil.setAttribute(
			'aria-label',
			filled( strings.rename || 'Rename %s', name )
		);
	}

	if ( handle ) {
		// The repeater rewrites the handle's name from this template every
		// time the order changes, so the file's name goes in the template
		// and survives a move.
		const template = filled(
			strings.reorder || 'Reorder %s, {position} of {total}',
			name
		);
		const rows = Array.from( row.parentNode.children );

		handle.dataset.labelTemplate = template;
		handle.setAttribute(
			'aria-label',
			template
				.replace( '{position}', String( rows.indexOf( row ) + 1 ) )
				.replace( '{total}', String( rows.length ) )
		);
	}
}

/**
 * Say what a row's file is called: the name it was given with its own under
 * it, or its own.
 *
 * @param {Element} tile The row's file.
 */
function title( tile ) {
	const box = tile.querySelector( '.field-kit__attachment-label' );
	const given = box ? box.value.trim() : '';
	const parts = given ? [ given, '' ] : splitName( tile.dataset.name || '' );
	const file = tile.querySelector( '.field-kit__attachment-file' );

	tile.querySelector( '.field-kit__attachment-name-start' ).textContent =
		parts[ 0 ];
	tile.querySelector( '.field-kit__attachment-name-end' ).textContent =
		parts[ 1 ];

	file.textContent = tile.dataset.name || '';
	file.hidden = ! given;
}

/**
 * Draw a row for a path, and put the path in its input.
 *
 * @param {Element} wrap The list.
 * @param {Element} row  The row.
 * @param {string}  path The path.
 * @param {string}  size How large the file is, where whoever chose it knew.
 */
function fill( wrap, row, path, size ) {
	const rules = settings( wrap );
	const tile = tileOf( row );
	const input = tile.querySelector( '.field-kit__attachment-path' );
	const box = tile.querySelector( '.field-kit__attachment-label' );
	const name = nameOf( path, rules.strings );
	const kind = kindOf( name, rules.kinds );
	const source = locationOf( path, rules.locations );
	const location = rules.locations[ source ] || {};
	const icon = tile.querySelector( '.field-kit__attachment-icon' );

	tile.dataset.name = name;
	tile.dataset.kind = kind;
	tile.dataset.source = source;
	tile.querySelector( '.field-kit__attachment-name' ).title = name;

	if ( box ) {
		box.value = '';
		box.placeholder = name;
	}

	title( tile );

	tile.querySelector( '.field-kit__attachment-details' ).textContent = [
		size,
		location.label,
	]
		.filter( Boolean )
		.join( ' · ' );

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

	// A new file has said nothing yet: its boxes start clear, those for its
	// kind shown. Where it is on another list of the form already, it
	// says here what it says there.
	boxesOf( tile ).forEach( function ( checkbox ) {
		checkbox.querySelector(
			'.field-kit__attachment-checkbox-input'
		).checked = false;
	} );
	offer( tile );
	takeFromTwin( wrap, row );

	// Both: a panel listens for one to mark itself changed, and anything
	// watching the field listens for the other.
	input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

/* ----------------------------------------------------------------------
 * Checkboxes under a file, and a file that is one thing on every list.
 * ------------------------------------------------------------------- */

/**
 * A file's checkboxes.
 *
 * @param {Element} tile The file.
 * @return {Element[]} Each box's label.
 */
function boxesOf( tile ) {
	return Array.from(
		tile.querySelectorAll( ':scope > .field-kit__attachment-checkbox' )
	);
}

/**
 * Show each box only where the file is of a kind it is offered for; one
 * hidden sends nothing, so the file keeps whatever it had.
 *
 * @param {Element} tile The file.
 */
function offer( tile ) {
	const kind = tile.dataset.kind || '';

	boxesOf( tile ).forEach( function ( box ) {
		const kinds = ( box.dataset.kinds || '' )
			.split( ' ' )
			.filter( Boolean );
		const offered =
			'' !== kind && ( ! kinds.length || kinds.includes( kind ) );

		box.hidden = ! offered;
		box.querySelectorAll( 'input' ).forEach( function ( input ) {
			input.disabled = ! offered;
		} );
	} );
}

/**
 * The rows of the form's other shared lists holding the same file.
 *
 * @param {Element} wrap The list the row is in.
 * @param {Element} row  The row.
 * @return {Element[]} The rows.
 */
function twinsOf( wrap, row ) {
	const input = tileOf( row )?.querySelector( '.field-kit__attachment-path' );

	if ( ! input || ! input.value || ! settings( wrap ).shared ) {
		return [];
	}

	const scope = wrap.closest( 'form' ) || document;

	return Array.from(
		scope.querySelectorAll( '.field-kit__attachments' )
	).flatMap( function ( other ) {
		if ( ! mine( other ) || ! settings( other ).shared ) {
			return [];
		}

		const twin = rowFor( other, input.value );

		return twin && twin !== row ? [ twin ] : [];
	} );
}

/**
 * A file just put in a row says what another list says of it.
 *
 * @param {Element} wrap The list.
 * @param {Element} row  The row.
 */
function takeFromTwin( wrap, row ) {
	const twin = twinsOf( wrap, row )[ 0 ];

	if ( ! twin ) {
		return;
	}

	const tile = tileOf( row );
	const theirs = tileOf( twin );
	const box = tile.querySelector( '.field-kit__attachment-label' );
	const named = theirs.querySelector( '.field-kit__attachment-label' );

	if ( box && named ) {
		box.value = named.value;
		title( tile );
	}

	boxesOf( tile ).forEach( function ( own ) {
		const same = theirs.querySelector(
			':scope > .field-kit__attachment-checkbox[data-checkbox="' +
				own.dataset.checkbox +
				'"] .field-kit__attachment-checkbox-input'
		);

		if ( same ) {
			own.querySelector(
				'.field-kit__attachment-checkbox-input'
			).checked = same.checked;
		}
	} );
}

/**
 * Say a name or a box's answer in every other list holding the same file:
 * each says so in turn, and finds the rest saying it already.
 *
 * @param {Element} control The name's box or a checkbox, just changed.
 */
function tellTwins( control ) {
	const wrap = listOf( control );
	const row = control.closest( '.field-kit__repeater-row' );

	if ( ! wrap || ! row ) {
		return;
	}

	const checkbox = control.closest( '.field-kit__attachment-checkbox' );

	twinsOf( wrap, row ).forEach( function ( twin ) {
		const tile = tileOf( twin );
		const theirs = checkbox
			? tile.querySelector(
					':scope > .field-kit__attachment-checkbox[data-checkbox="' +
						checkbox.dataset.checkbox +
						'"] .field-kit__attachment-checkbox-input'
				)
			: tile.querySelector( '.field-kit__attachment-label' );

		if ( ! theirs ) {
			return;
		}

		if ( checkbox && theirs.checked !== control.checked ) {
			theirs.checked = control.checked;
			theirs.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} else if ( ! checkbox && theirs.value !== control.value ) {
			theirs.value = control.value;
			theirs.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
	} );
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
 * @param {string}  size How large it is, where that is known.
 * @return {Element|null} Its row, or the row that already had it.
 */
function add( wrap, path, size ) {
	const list = Repeater.own( wrap, '.field-kit__repeater-rows' );

	if ( ! list ) {
		return null;
	}

	// The same file twice in one list is one file, and the save would make
	// it one anyway.
	const existing = rowFor( wrap, path );

	if ( existing ) {
		return existing;
	}

	const before = list.children.length;

	// The repeater's own way of adding a row, so the new one is numbered,
	// bound and announced like any other. Quietly: focus stays where files
	// are added, for the next one.
	Repeater.add( wrap, '', null, null, true );

	if ( list.children.length === before ) {
		return null;
	}

	const row = list.lastElementChild;

	fill( wrap, row, path, size );
	announce( Repeater.status( wrap ), tileOf( row ).dataset.name );

	return row;
}

/* ----------------------------------------------------------------------
 * Names of their own.
 * ------------------------------------------------------------------- */

/**
 * Open the box a row's name is written in.
 *
 * @param {Element} row The row.
 */
function rename( row ) {
	const tile = tileOf( row );
	const box = tile.querySelector( '.field-kit__attachment-label' );

	if ( ! box || renaming.has( box ) ) {
		return;
	}

	renaming.set( box, box.value );
	tile.classList.add( 'is-renaming' );
	box.hidden = false;
	box.focus();
	box.select();
}

/**
 * Put the box away, with the name as written or as it was.
 *
 * @param {Element} box     The box.
 * @param {boolean} keep    Whether what was written is kept.
 * @param {boolean} refocus Whether focus goes back to the button that opened it.
 */
function renamed( box, keep, refocus ) {
	if ( ! renaming.has( box ) ) {
		return;
	}

	const tile = box.closest( '.field-kit__attachment' );
	const was = renaming.get( box );

	// First: hiding a box with focus in it sends it a blur.
	renaming.delete( box );

	if ( ! keep && box.value !== was ) {
		box.value = was;
		box.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	box.hidden = true;
	tile.classList.remove( 'is-renaming' );
	title( tile );

	if ( refocus ) {
		tile.querySelector( '.field-kit__attachment-rename' ).focus();
	}
}

/* ----------------------------------------------------------------------
 * Files dropped on the list.
 * ------------------------------------------------------------------- */

/**
 * Whether what is being dragged is files from the computer.
 *
 * @param {DragEvent} event The drag.
 * @return {boolean} Whether it is.
 */
function hasFiles( event ) {
	return Array.from( event.dataTransfer?.types || [] ).includes( 'Files' );
}

/**
 * Upload files one after another, each a row once it is there.
 *
 * @param {Element} wrap  The list.
 * @param {File[]}  files The files.
 */
async function take( wrap, files ) {
	const strings = settings( wrap ).strings;
	const picker = Repeater.own( wrap, '.field-kit__attachments-picker' );
	const progress = Repeater.own( wrap, '.field-kit__attachments-progress' );
	const error = Repeater.own( wrap, '.field-kit__attachments-error' );
	const failed = [];
	let params = {};

	try {
		params = JSON.parse( picker.dataset.uploadParams || '{}' );
	} catch {
		params = {};
	}

	error.hidden = true;
	progress.hidden = false;

	for ( const file of files ) {
		const says = ( percent ) => {
			progress.textContent = (
				strings.uploading || 'Uploading {name}… {percent}%'
			)
				.replace( '{name}', file.name )
				.replace( '{percent}', String( percent ) );
		};

		says( 0 );

		if ( tooLarge( file ) ) {
			failed.push( filled( strings.tooLarge || '%s', file.name ) );
			continue;
		}

		try {
			const there = await upload( file, params, says );

			add( wrap, there.url, there.filesizeHumanReadable || '' );
		} catch ( reason ) {
			failed.push(
				[ filled( strings.failed || '%s', file.name ), reason.message ]
					.filter( Boolean )
					.join( ' ' )
			);
		}
	}

	progress.hidden = true;
	progress.textContent = '';
	error.textContent = failed.join( ' ' );
	error.hidden = ! failed.length;
}

/**
 * The list files are being dragged over, which takes them if it can.
 *
 * @param {DragEvent} event The drag.
 * @return {Element|null} The list.
 */
function over( event ) {
	const wrap =
		event.target.closest && hasFiles( event ) && canUpload()
			? listOf( event.target )
			: null;

	if ( wrap ) {
		event.preventDefault();
		event.stopPropagation();
	}

	return wrap;
}

/**
 * Listen on the document, once.
 */
function listen() {
	document.addEventListener( 'click', function ( event ) {
		if ( ! event.target.closest ) {
			return;
		}

		const pencil = event.target.closest( '.field-kit__attachment-rename' );

		if ( pencil && listOf( pencil ) ) {
			rename( pencil.closest( '.field-kit__repeater-row' ) );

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

	document.addEventListener(
		'keydown',
		function ( event ) {
			if (
				! renaming.has( event.target ) ||
				! [ 'Enter', 'Escape' ].includes( event.key )
			) {
				return;
			}

			// Enter would submit the form with the box still open, and Escape
			// further up closes a whole panel. Heard on its way down, so
			// before either.
			event.preventDefault();
			event.stopPropagation();
			renamed( event.target, 'Enter' === event.key, true );
		},
		true
	);

	document.addEventListener( 'focusout', function ( event ) {
		renamed( event.target, true, false );
	} );

	// A name written anywhere else -- the same file in another list, kept in
	// step by whoever owns them -- is said at once.
	document.addEventListener( 'input', function ( event ) {
		if (
			! event.target.matches?.( '.field-kit__attachment-label' ) ||
			! listOf( event.target )
		) {
			return;
		}

		if ( ! renaming.has( event.target ) ) {
			title( event.target.closest( '.field-kit__attachment' ) );
		}

		tellTwins( event.target );
	} );

	// What a picker chose. It arrives as the value of the bar's own input,
	// from the media library and from a source alike, one at a time.
	document.addEventListener( 'change', function ( event ) {
		const input = event.target;

		if (
			input.matches?.( '.field-kit__attachment-checkbox-input' ) &&
			listOf( input )
		) {
			tellTwins( input );

			return;
		}

		if (
			! input.matches ||
			! input.matches(
				'.field-kit__attachments-picker .field-kit__media-value'
			)
		) {
			return;
		}

		const path = input.value;
		const size = input.dataset.size || '';
		const wrap = listOf( input );

		input.value = '';
		delete input.dataset.size;

		if ( path && wrap ) {
			add( wrap, path, size );
		}
	} );

	[ 'dragenter', 'dragover' ].forEach( function ( type ) {
		document.addEventListener( type, function ( event ) {
			const wrap = over( event );

			if ( wrap ) {
				wrap.classList.add( 'is-dropping' );
			}
		} );
	} );

	document.addEventListener( 'dragleave', function ( event ) {
		const wrap = event.target.closest ? listOf( event.target ) : null;

		if ( wrap && ! wrap.contains( event.relatedTarget ) ) {
			wrap.classList.remove( 'is-dropping' );
		}
	} );

	document.addEventListener( 'drop', function ( event ) {
		const wrap = over( event );

		if ( wrap ) {
			wrap.classList.remove( 'is-dropping' );
			take( wrap, Array.from( event.dataTransfer.files ) );
		}
	} );
}

const Attachments = {
	/**
	 * Name every list's rows after their files, and offer to take files
	 * dropped on it where somebody may upload.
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
			const note = Repeater.own( wrap, '.field-kit__attachments-drop' );

			Array.from( list ? list.children : [] ).forEach( function ( row ) {
				label( wrap, row );
			} );

			if ( note ) {
				note.hidden = ! canUpload();
			}
		} );
	},

	add,
	fill,
};

export default Attachments;
