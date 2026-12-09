/**
 * Putting text on the clipboard: one module, no dependencies, for any
 * script, admin or storefront -- the field kit's copy buttons, the tables'
 * copy cells and the panels' copy button import it, and a page's own script
 * module imports it by its id (Clipboard::id(), `sugarcommerce-clipboard`
 * unprefixed), as a storefront's "Copy" beside a licence key does:
 * `copyText()`, `selectText()`, and `copyOnClick()` for a page's buttons.
 *
 * The asynchronous clipboard needs a secure context, which a site on plain
 * http is not, so there is the older way behind it.
 */

/**
 * Copy text, and say whether it was copied.
 *
 * @param {string} text What to copy.
 * @return {Promise<boolean>} Whether it was.
 */
export function copyText( text ) {
	const value = String( text ?? '' );

	if ( window.navigator.clipboard && window.isSecureContext ) {
		return window.navigator.clipboard.writeText( value ).then(
			() => true,
			() => false
		);
	}

	const area = document.createElement( 'textarea' );
	let done = false;

	area.value = value;
	area.setAttribute( 'readonly', '' );
	area.style.position = 'fixed';
	area.style.opacity = '0';
	document.body.append( area );
	area.select();

	try {
		done = document.execCommand( 'copy' );
	} catch {
		done = false;
	}

	area.remove();

	return Promise.resolve( done );
}

/**
 * Select what an element shows, for somebody to copy by hand where the
 * clipboard said no.
 *
 * @param {Element} element What to select.
 */
export function selectText( element ) {
	const range = element.ownerDocument.createRange();
	const chosen = element.ownerDocument.defaultView.getSelection();

	range.selectNodeContents( element );
	chosen.removeAllRanges();
	chosen.addRange( range );
}

/**
 * Copy buttons, heard on one listener: a click on any button matching
 * `selector` -- rows drawn later included -- copies its value, marks it
 * `is-copied` for a moment, and says so (its label's words swapped, a
 * screen reader told). Where the clipboard says no, what the caller
 * names is selected, to copy by hand. Two copies of this on one page
 * (two plugins' prefixed packages) copy a click once.
 *
 * @param {Document|Element} root                The part of the page to listen on.
 * @param {Object}           options             How.
 * @param {string}           options.selector    The buttons.
 * @param {Function}         [options.value]     A button's value (its `data-copy`).
 * @param {number}           [options.copiedFor] How long `is-copied` stays, in milliseconds (2000).
 * @param {string}           [options.label]     The element in a button whose words become "Copied".
 * @param {Function}         [options.copied]    A button's "Copied" words (its `data-copied`).
 * @param {Function}         [options.fallback]  The element to select when the clipboard says no.
 * @param {Function}         [options.announce]  Says the words to a screen reader (wp.a11y.speak).
 * @return {() => void} Stops listening.
 */
export function copyOnClick( root, options ) {
	const {
		selector,
		value = ( button ) => button.dataset.copy || '',
		copiedFor = 2000,
		label = '',
		copied = ( button ) => button.dataset.copied || '',
		fallback = null,
		announce = null,
	} = options;

	const listener = async ( event ) => {
		const button = event.target.closest?.( selector );

		if ( ! button || event.sugarcommerceCopied ) {
			return;
		}

		event.sugarcommerceCopied = true;
		event.preventDefault();

		if ( ! ( await copyText( value( button ) ) ) ) {
			const select = fallback ? fallback( button ) : null;

			if ( select ) {
				selectText( select );
			}

			return;
		}

		const words = copied( button );
		const part = label ? button.querySelector( label ) : null;

		button.sugarcommerceWords ??= part ? part.textContent : '';
		button.classList.add( 'is-copied' );

		if ( part && words ) {
			part.textContent = words;
		}

		if ( announce ) {
			announce( words );
		}

		window.clearTimeout( button.sugarcommerceCopiedTimer );
		button.sugarcommerceCopiedTimer = window.setTimeout( () => {
			button.classList.remove( 'is-copied' );

			if ( part ) {
				part.textContent = button.sugarcommerceWords;
			}

			delete button.sugarcommerceWords;
		}, copiedFor );
	};

	root.addEventListener( 'click', listener );

	return () => root.removeEventListener( 'click', listener );
}
