/**
 * A short notice at the foot of the screen, with one thing to do about it:
 * "Keys deleted. Undo".
 *
 * Drawn as WordPress's own snackbars are -- dark, at the bottom left of the
 * content, clear of a settings page's save bar -- and read out through a
 * polite live region. One at a time: a second replaces the first, whose
 * chance to act has then gone. It stays while the pointer is on it or focus
 * is in it, so somebody reaching for its button is not beaten to it, and
 * otherwise goes after `timeout`.
 */

const Snackbar = {
	/**
	 * The one showing, if any.
	 *
	 * @type {{bar: Element, timer: number, done: Function}|null}
	 */
	current: null,

	/**
	 * Show one.
	 *
	 * @param {string}   text               What happened.
	 * @param {Object}   [options]          Its button and how long it stays.
	 * @param {string}   [options.action]   The button's word, such as "Undo".
	 * @param {Function} [options.onAction] What it does.
	 * @param {Function} [options.onExpire] Called when it goes without it
	 *                                      being pressed: replaced, timed
	 *                                      out or dismissed.
	 * @param {number}   [options.timeout]  How long it stays, in ms.
	 * @return {Element} The notice.
	 */
	show( text, options = {} ) {
		Snackbar.dismiss();

		const region = Snackbar.region();
		const bar = document.createElement( 'div' );
		const words = document.createElement( 'span' );
		const timeout = options.timeout || 10000;

		bar.className = 'field-kit__snackbar';
		words.className = 'field-kit__snackbar-text';
		words.textContent = text;
		bar.appendChild( words );

		let timer = 0;
		let pressed = false;

		const done = function () {
			window.clearTimeout( timer );
			bar.remove();

			if ( Snackbar.current && Snackbar.current.bar === bar ) {
				Snackbar.current = null;
			}

			if ( ! pressed && 'function' === typeof options.onExpire ) {
				options.onExpire();
			}
		};

		const start = function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( done, timeout );
		};

		if ( options.action ) {
			const button = document.createElement( 'button' );

			button.type = 'button';
			button.className = 'field-kit__snackbar-action';
			button.textContent = options.action;
			button.addEventListener( 'click', function () {
				pressed = true;
				done();

				if ( 'function' === typeof options.onAction ) {
					options.onAction();
				}
			} );
			bar.appendChild( button );
		}

		// Held while it is being reached for.
		bar.addEventListener( 'mouseenter', function () {
			window.clearTimeout( timer );
		} );
		bar.addEventListener( 'mouseleave', start );
		bar.addEventListener( 'focusin', function () {
			window.clearTimeout( timer );
		} );
		bar.addEventListener( 'focusout', function ( event ) {
			if ( ! bar.contains( event.relatedTarget ) ) {
				start();
			}
		} );

		region.appendChild( bar );
		start();

		Snackbar.current = { bar, done };

		return bar;
	},

	/**
	 * Take the one showing away, as if its time had run out.
	 */
	dismiss() {
		if ( Snackbar.current ) {
			Snackbar.current.done();
		}
	},

	/**
	 * The live region the notices are drawn in, made once.
	 *
	 * @return {Element} The region.
	 */
	region() {
		let region = document.querySelector( '.field-kit__snackbars' );

		if ( ! region ) {
			region = document.createElement( 'div' );
			region.className = 'field-kit__snackbars';
			region.setAttribute( 'aria-live', 'polite' );
			region.setAttribute( 'aria-relevant', 'additions' );
			document.body.appendChild( region );
		}

		return region;
	},
};

export default Snackbar;
