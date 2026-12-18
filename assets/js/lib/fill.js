/**
 * Filling a translated sentence's places. Its own module, with nothing to
 * read and nothing to set up, so a script outside the field kit -- the
 * uploader, on a storefront -- can import it; lib/config.js passes it on.
 */

/**
 * Fill a translated sentence's places -- `%s`, or `%1$s`, `%2$s` in the
 * translator's order, `%d` for a number -- in one pass, so what goes in is
 * put in as it is: a "$&" typed in a name stays one, and a "%2$s" in the
 * first value is not filled by the second.
 *
 * @param {string}             text   The sentence.
 * @param {...(string|number)} values What goes in, in order.
 * @return {string} The sentence.
 */
export function fill( text, ...values ) {
	let next = 0;

	return String( text || '' ).replace( /%(?:(\d+)\$)?[sd]/g, ( match, at ) =>
		String( values[ at ? Number( at ) - 1 : next++ ] ?? '' )
	);
}
