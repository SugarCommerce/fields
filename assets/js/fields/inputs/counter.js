/**
 * Character count: a bar along the bottom of the control, filling towards
 * the length to aim for or the most allowed, and the same in words for
 * assistive technology, said once typing pauses.
 *
 * PHP draws both from the saved value (Markup::counter()), so a count this
 * never reaches is right until the first keystroke rather than blank.
 */

import { t } from '../../lib/config';
import { ours } from '../../lib/dom';

const Counter = {
	/**
	 * How long typing has to stop before the words are announced, in ms.
	 *
	 * A polite region still queues every change; announced on each key it
	 * reads "1 of 40, 2 of 40, 3 of 40" over whatever is being typed.
	 */
	PAUSE: 800,

	/**
	 * The share of a hard limit past which the bar warns, as Markup::NEAR.
	 */
	NEAR: 0.85,

	/**
	 * Bind every count within a root.
	 *
	 * @param {Element} root Container.
	 */
	init( root ) {
		ours( root, '[data-counter]' ).forEach( function ( counter ) {
			if ( counter.dataset.fkBound ) {
				return;
			}

			counter.dataset.fkBound = '1';

			const control = Counter.control( counter );

			if ( ! control ) {
				return;
			}

			let timer = 0;

			control.addEventListener( 'input', function () {
				Counter.update( counter, control );

				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					Counter.announce( counter, control );
				}, Counter.PAUSE );
			} );
		} );
	},

	/**
	 * The control a count belongs to.
	 *
	 * The one rendered immediately before it -- bare, or inside the
	 * wrapper an affix or a reveal button puts round it. Found from the
	 * count rather than by id, so a count in a repeater row cloned from
	 * the template follows its own input and not the first on the page.
	 *
	 * @param {Element} counter The count.
	 * @return {Element|null} The input or textarea, if there is one.
	 */
	control( counter ) {
		const previous = counter.previousElementSibling;

		if ( ! previous ) {
			return null;
		}

		if ( 'INPUT' === previous.tagName || 'TEXTAREA' === previous.tagName ) {
			return previous;
		}

		return previous.querySelector( 'input, textarea' );
	},

	/**
	 * The limits a count measures against.
	 *
	 * @param {Element} counter The count.
	 * @param {Element} control The input or textarea.
	 * @return {{length: number, max: number, soft: number}} Characters
	 *     typed, the hard limit or 0, and the soft limit or 0.
	 */
	measure( counter, control ) {
		return {
			// Characters, as PHP counted the initial value, rather than
			// code units -- an emoji is one character to whoever typed it.
			length: Array.from( control.value || '' ).length,
			max: parseInt( control.getAttribute( 'maxlength' ), 10 ) || 0,
			soft: parseInt( counter.dataset.soft, 10 ) || 0,
		};
	},

	/**
	 * Move the bar: its width and its colour.
	 *
	 * @param {Element} counter The count.
	 * @param {Element} control The input or textarea.
	 */
	update( counter, control ) {
		const { length, max, soft } = Counter.measure( counter, control );
		const state = Counter.state( length, max, soft );

		control.style.setProperty(
			'--field-kit-fill',
			String( Counter.fill( length, max, soft ) )
		);

		if ( state ) {
			control.dataset.countState = state;
		} else {
			delete control.dataset.countState;
		}
	},

	/**
	 * Put the count into words, for the live region to say.
	 *
	 * @param {Element} counter The count.
	 * @param {Element} control The input or textarea.
	 */
	announce( counter, control ) {
		const { length, max, soft } = Counter.measure( counter, control );

		counter.textContent = Counter.text( length, max, soft );
	},

	/**
	 * The share of the bar that is filled, as Markup::fill() works it out.
	 *
	 * @param {number} length Characters.
	 * @param {number} max    The hard limit, or 0.
	 * @param {number} soft   The length to aim for, or 0.
	 * @return {number} From 0 to 1.
	 */
	fill( length, max, soft ) {
		const target = soft || max;

		if ( ! target || length < 1 ) {
			return 0;
		}

		return Math.round( Math.min( 1, length / target ) * 10000 ) / 10000;
	},

	/**
	 * Where a count stands, as Markup::count_state() says.
	 *
	 * @param {number} length Characters.
	 * @param {number} max    The hard limit, or 0.
	 * @param {number} soft   The length to aim for, or 0.
	 * @return {string} 'over', 'full', 'soft', 'near' or ''.
	 */
	state( length, max, soft ) {
		if ( max > 0 && length > max ) {
			return 'over';
		}

		if ( max > 0 && length === max ) {
			return 'full';
		}

		if ( soft > 0 ) {
			return length > soft ? 'soft' : '';
		}

		return max > 0 && length >= max * Counter.NEAR ? 'near' : '';
	},

	/**
	 * The words of a count, as Markup::count() writes them.
	 *
	 * @param {number} length Characters.
	 * @param {number} max    The hard limit, or 0.
	 * @param {number} soft   The length to aim for, or 0.
	 * @return {string} The count.
	 */
	text( length, max, soft ) {
		let words;

		if ( ! soft ) {
			words = t( 'countOf', '%1$d of %2$d characters' )
				.replace( '%1$d', length )
				.replace( '%2$d', max );
		} else if ( ! max ) {
			words = t( 'countSuggested', '%1$d of %2$d characters suggested' )
				.replace( '%1$d', length )
				.replace( '%2$d', soft );
		} else {
			words = t(
				'countUpTo',
				'%1$d of %2$d characters suggested, %3$d at most'
			)
				.replace( '%1$d', length )
				.replace( '%2$d', soft )
				.replace( '%3$d', max );
		}

		const states = {
			over: t( 'countOver', 'Over the limit.' ),
			full: t( 'countFull', 'Limit reached.' ),
			soft: t( 'countSoft', 'Longer than suggested.' ),
		};
		const state = Counter.state( length, max, soft );

		return states[ state ] ? words + '. ' + states[ state ] : words;
	},
};

export default Counter;
