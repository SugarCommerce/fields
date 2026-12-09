/**
 * Asking before something happens, in the page: a question with yes and
 * no (`ask()`), a question with a box to type in (`askFor()`) or several
 * (`askForm()`), a form or a
 * button that asks first (`askBefore()`), and every such button of a page,
 * drawn now or later (`askOnClick()`); and saying something that needs
 * only an OK (`tell()`). For any script -- admin or storefront -- that
 * would otherwise call the browser's confirm(), prompt() or alert(): those
 * stop the page, cannot be styled or worded by the site, and some browsers
 * offer to stop showing them, after which every question is answered no.
 *
 * The question is a native modal `<dialog>`: the rest of the page cannot
 * be reached while it is open, Escape answers no, the focus starts on the
 * answer that loses nothing (no, for a `danger` question) and goes back
 * where it was.
 *
 * This file is the questions and nothing else, so a bundler can take it:
 * a webpack-built script of another SugarCommerce package imports it from
 * the sibling clone at build time, and its look (assets/css/dialog.css)
 * with it, into the build's stylesheet. The script module (../dialog.js)
 * is this file with that stylesheet linked from beside it.
 */

/** The words when a caller gives none. */
export const WORDS = {
	accept: 'OK',
	cancel: 'Cancel',
};

let count = 0;

/** The stylesheet to link before the first question, if any (linkStylesheet()). */
let stylesheet = '';

/**
 * Link a stylesheet before the first question a document is asked: the
 * script module's own (assets/css/dialog.css). A build that carries the
 * look in its own stylesheet links none.
 *
 * @param {string} href The stylesheet's address.
 */
export function linkStylesheet( href ) {
	stylesheet = String( href || '' );
}

/**
 * Link the stylesheet, once a document.
 *
 * @param {Document} doc The document.
 */
function style( doc ) {
	if (
		! stylesheet ||
		doc.querySelector( 'link[data-sugarcommerce-dialog]' )
	) {
		return;
	}

	const link = doc.createElement( 'link' );

	link.rel = 'stylesheet';
	link.href = stylesheet;
	link.dataset.sugarcommerceDialog = '';
	doc.head.append( link );
}

/**
 * Make an element.
 *
 * @param {Document} doc        The document.
 * @param {string}   tag        Its tag.
 * @param {Object}   attributes Its attributes.
 * @param {string}   [text]     Its text.
 * @return {HTMLElement} It.
 */
function make( doc, tag, attributes, text = '' ) {
	const element = doc.createElement( tag );

	Object.entries( attributes ).forEach( ( [ name, value ] ) =>
		element.setAttribute( name, value )
	);

	if ( text ) {
		element.textContent = text;
	}

	return element;
}

/**
 * Open a dialog and wait for its answer.
 *
 * @param {Object}             options What it asks (see ask()).
 * @param {HTMLElement[]}      extra   What goes between the words and the buttons.
 * @param {() => *}            yes     The answer for yes.
 * @param {*}                  no      The answer for no.
 * @param {HTMLElement | null} first   What the focus starts on; the right button when null.
 * @param {boolean}            [alone] Only the one button: something said, not asked.
 * @return {Promise<*>} The answer.
 */
function open( options, extra, yes, no, first, alone = false ) {
	const doc = options.document || document;
	const id = 'sugarcommerce-dialog-' + ++count;
	const back = doc.activeElement;
	const dialog = make( doc, 'dialog', {
		class: [ 'sugarcommerce-dialog', options.className || '' ]
			.join( ' ' )
			.trim(),
		role: extra.length ? 'dialog' : 'alertdialog',
		'aria-labelledby': id + '-title',
	} );
	const form = make( doc, 'form', {
		method: 'dialog',
		class: 'sugarcommerce-dialog__form',
	} );
	const buttons = make( doc, 'div', {
		class: 'sugarcommerce-dialog__actions',
	} );
	const cancel = make(
		doc,
		'button',
		{ type: 'button', class: 'button sugarcommerce-dialog__cancel' },
		options.cancel || WORDS.cancel
	);
	const accept = make(
		doc,
		'button',
		{
			type: 'submit',
			class:
				'button sugarcommerce-dialog__accept ' +
				( options.danger ? 'is-destructive' : 'button-primary' ),
		},
		options.accept || WORDS.accept
	);

	style( doc );

	form.append(
		make(
			doc,
			'h2',
			{ class: 'sugarcommerce-dialog__title', id: id + '-title' },
			options.title || ''
		)
	);

	if ( options.text ) {
		form.append(
			make(
				doc,
				'p',
				{ class: 'sugarcommerce-dialog__text', id: id + '-text' },
				options.text
			)
		);
		dialog.setAttribute( 'aria-describedby', id + '-text' );
	}

	form.append( ...extra );
	if ( alone ) {
		buttons.append( accept );
	} else {
		buttons.append( cancel, accept );
	}
	form.append( buttons );
	dialog.append( form );
	doc.body.append( dialog );

	return new Promise( ( resolve ) => {
		let settled = false;

		const settle = ( answer ) => {
			if ( settled ) {
				return;
			}

			settled = true;

			if ( dialog.open && 'function' === typeof dialog.close ) {
				dialog.close();
			}

			dialog.remove();

			if (
				back &&
				'function' === typeof back.focus &&
				back.isConnected
			) {
				back.focus();
			}

			resolve( answer );
		};

		form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();

			// A box that must be filled in and is not: it says so, and the
			// dialog stays.
			if (
				'function' === typeof form.reportValidity &&
				! form.reportValidity()
			) {
				return;
			}

			settle( yes() );
		} );
		cancel.addEventListener( 'click', () => settle( no ) );

		// Escape, or the browser closing it another way.
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			settle( no );
		} );
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				settle( no );
			}
		} );

		if ( 'function' === typeof dialog.showModal ) {
			dialog.showModal();
		} else {
			dialog.setAttribute( 'open', '' );
		}

		( first || ( options.danger && ! alone ? cancel : accept ) ).focus();
	} );
}

/**
 * Ask a question: yes or no.
 *
 * @param {Object}   options             What to ask.
 * @param {string}   options.title       The question.
 * @param {string}   [options.text]      What it means, if it needs saying.
 * @param {string}   [options.accept]    The word for yes ("OK").
 * @param {string}   [options.cancel]    The word for no ("Cancel").
 * @param {boolean}  [options.danger]    Yes destroys something: a red button, and the focus on no.
 * @param {string}   [options.className] A class for the dialog, beside its own.
 * @param {Document} [options.document]  The document to ask in.
 * @return {Promise<boolean>} The answer.
 */
export function ask( options ) {
	return open( options, [], () => true, false, null );
}

/**
 * Say something that needs only an OK -- what went wrong, what is
 * missing -- in place of the browser's alert(). Escape closes it too.
 *
 * @param {Object}   options             What to say.
 * @param {string}   options.title       What happened.
 * @param {string}   [options.text]      More, if it needs saying.
 * @param {string}   [options.accept]    The word for the button ("OK").
 * @param {string}   [options.className] A class for the dialog, beside its own.
 * @param {Document} [options.document]  The document to say it in.
 * @return {Promise<void>} Once it is closed.
 */
export function tell( options ) {
	return open(
		{ ...options, danger: false },
		[],
		() => undefined,
		undefined,
		null,
		true
	);
}

/**
 * A labelled box for a dialog: the label and its input, select or
 * textarea.
 *
 * @param {Document} doc   The document.
 * @param {Object}   field The box (see askFor() and askForm()).
 * @param {string}   id    Its id.
 * @return {{ parts: HTMLElement[], box: HTMLElement }} What to add, and the box.
 */
function boxFor( doc, field, id ) {
	const label = make(
		doc,
		'label',
		{ class: 'sugarcommerce-dialog__label', for: id },
		field.label || ''
	);
	const options = Array.isArray( field.options ) ? field.options : null;
	let tag = 'input';

	if ( options ) {
		tag = 'select';
	} else if ( field.multiline ) {
		tag = 'textarea';
	}

	const box = make( doc, tag, {
		class: 'sugarcommerce-dialog__box',
		id,
	} );

	if ( field.name ) {
		box.setAttribute( 'name', field.name );
	}

	if ( options ) {
		options.forEach( ( option ) => {
			const choice = make(
				doc,
				'option',
				{ value: String( option.value ?? '' ) },
				String( option.label ?? option.value ?? '' )
			);

			box.append( choice );
		} );
	} else if ( ! field.multiline ) {
		box.type = field.type || 'text';
	}

	if ( field.placeholder && ! options ) {
		box.placeholder = field.placeholder;
	}

	if ( field.min && ! options ) {
		box.setAttribute( 'min', String( field.min ) );
	}

	box.required = Boolean( field.required );
	box.value =
		undefined === field.value || null === field.value
			? ''
			: String( field.value );

	const parts = [ label, box ];

	if ( field.description ) {
		const help = make(
			doc,
			'p',
			{ class: 'sugarcommerce-dialog__help', id: id + '-help' },
			field.description
		);

		box.setAttribute( 'aria-describedby', id + '-help' );
		parts.push( help );
	}

	return { parts, box };
}

/**
 * Ask for something typed: a name, a reason, an address.
 *
 * @param {Object}  options               What to ask, as ask(), and the box.
 * @param {string}  options.label         The box's label.
 * @param {string}  [options.value]       What is in it to start with.
 * @param {string}  [options.type]        Its type (`text`).
 * @param {string}  [options.placeholder] Its placeholder.
 * @param {boolean} [options.required]    Whether it must be filled in.
 * @param {boolean} [options.multiline]   A box of several lines.
 * @return {Promise<string|null>} What was typed, or null for no.
 */
export function askFor( options ) {
	const doc = options.document || document;
	const { parts, box } = boxFor(
		doc,
		{ ...options, description: undefined },
		'sugarcommerce-dialog-box-' + ( count + 1 )
	);

	return open( options, parts, () => box.value, null, box );
}

/**
 * Ask for several things at once: a date and a number, a reason and a
 * note. Each box is as askFor()'s, named, and a select for one with
 * `options`; the answer is every box's value by its name.
 *
 * @param {Object}   options        What to ask, as ask(), and the boxes.
 * @param {Object[]} options.fields The boxes, in order: `name`, `label`, and any of
 *                                  `value`, `type` (`text`, `date`, `number`, `email`…),
 *                                  `placeholder`, `required`, `multiline`, `min`,
 *                                  `description` and `options` (`[ { value, label } ]`).
 * @return {Promise<Object<string, string>|null>} The values by name, or null for no.
 */
export function askForm( options ) {
	const doc = options.document || document;
	const base = 'sugarcommerce-dialog-form-' + ( count + 1 ) + '-';
	const boxes = [];
	const parts = [];

	( options.fields || [] ).forEach( ( field, index ) => {
		const made = boxFor( doc, field, base + index );

		boxes.push( [ String( field.name || index ), made.box ] );
		parts.push(
			make( doc, 'div', { class: 'sugarcommerce-dialog__field' } )
		);
		parts[ parts.length - 1 ].append( ...made.parts );
	} );

	return open(
		options,
		parts,
		() =>
			Object.fromEntries(
				boxes.map( ( [ name, box ] ) => [ name, box.value ] )
			),
		null,
		boxes.length ? boxes[ 0 ][ 1 ] : null
	);
}

/**
 * The question's answer: askForm()'s values for one with `fields`, ask()'s
 * yes or no for any other. Null or false is no.
 *
 * @param {Object} asking What to ask.
 * @return {Promise<Object|boolean|null>} The answer.
 */
function answerTo( asking ) {
	return Array.isArray( asking.fields ) && asking.fields.length
		? askForm( asking )
		: ask( asking );
}

/**
 * Make a form, or a button or link, ask before it goes: a form's submit
 * waits for yes and is then sent as it would have been (with the button
 * that sent it); a button's or a link's click the same.
 *
 * @param {HTMLElement}                element The form, button or link.
 * @param {Object|(() => Object|null)} options What to ask (as ask()), or a function returning it -- null not to ask.
 * @return {() => void} Stops asking.
 */
export function askBefore( element, options ) {
	const question = () =>
		'function' === typeof options ? options( element ) : options;
	const isForm = 'FORM' === element.tagName;
	let asked = false;

	const listener = async ( event ) => {
		const asking = question();

		if ( asked || ! asking ) {
			asked = false;

			return;
		}

		event.preventDefault();

		const submitter = event.submitter || null;

		if ( ! ( await ask( asking ) ) ) {
			return;
		}

		asked = true;

		if ( ! isForm ) {
			element.click();
		} else if ( 'function' === typeof element.requestSubmit ) {
			element.requestSubmit( submitter );
		} else {
			// No submit event comes of this one.
			asked = false;
			element.submit();
		}
	};

	element.addEventListener( isForm ? 'submit' : 'click', listener );

	return () =>
		element.removeEventListener( isForm ? 'submit' : 'click', listener );
}

/**
 * Make every button or link a selector matches within a root ask before it
 * goes -- those drawn after this was called too: one listener, as
 * askBefore() makes for one element. A list's row actions, drawn again
 * each time the list reloads, ask this way. A question with `fields` asks
 * for them (askForm()). A question with `onAccept` has it called with the
 * element on yes -- and what was typed, for one with `fields` -- before the
 * click goes on: a link that carries its answer to the server adds it to
 * its address there.
 *
 * @param {Document|Element}                  root     Where to listen.
 * @param {string}                            selector What asks.
 * @param {(element: Element) => Object|null} options  What to ask (as ask()) for the element clicked, or null not to ask.
 * @return {() => void} Stops asking.
 */
export function askOnClick( root, selector, options ) {
	const asked = new WeakSet();

	const listener = async ( event ) => {
		const element =
			event.target && event.target.closest
				? event.target.closest( selector )
				: null;

		if ( ! element || ! root.contains( element ) ) {
			return;
		}

		// The click this listener made after yes: let it go.
		if ( asked.has( element ) ) {
			asked.delete( element );

			return;
		}

		const asking = options( element );

		if ( ! asking ) {
			return;
		}

		event.preventDefault();
		event.stopImmediatePropagation();

		const given = await answerTo( asking );

		if ( ! given ) {
			return;
		}

		// What yes does to the element before it goes: a link that
		// carries its answer to the server (`confirmed=1`), and what was
		// typed into a question with `fields` (askForm()'s values).
		if ( 'function' === typeof asking.onAccept ) {
			asking.onAccept( element, true === given ? null : given );
		}

		asked.add( element );
		element.click();
	};

	root.addEventListener( 'click', listener, true );

	return () => root.removeEventListener( 'click', listener, true );
}
