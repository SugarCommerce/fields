/**
 * Putting text on the clipboard: one module, no dependencies, for any
 * script -- the field kit's copy buttons import it, and a page's own script
 * module imports it by its id (Clipboard::id(), `sugarcommerce-clipboard`
 * unprefixed), as a storefront's "Copy" beside a licence key does.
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
