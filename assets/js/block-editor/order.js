/**
 * Putting a list in order: what the ordered picker and the gallery share.
 */

/**
 * A list with one entry moved.
 *
 * @param {Array}  list  The list.
 * @param {number} index Which entry.
 * @param {number} by    How far: -1 up, 1 down.
 * @return {Array} A new list; the same entries when it cannot move.
 */
export function moved( list, index, by ) {
	const to = index + by;

	if ( to < 0 || to >= list.length ) {
		return [ ...list ];
	}

	const next = [ ...list ];
	const [ entry ] = next.splice( index, 1 );

	next.splice( to, 0, entry );

	return next;
}
