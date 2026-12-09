/**
 * Asking before something happens, in the page, as a script module: the
 * questions of dialog/ask.js -- `ask()`, `askFor()`, `askForm()`, `askBefore()`,
 * `askOnClick()` and `tell()` -- with their stylesheet (assets/css/dialog.css) linked
 * from beside this file before the first one is asked. No dependencies.
 *
 * Imported by its id (Dialog::id(), `sugarcommerce-dialog` unprefixed):
 *
 *     import { ask } from 'sugarcommerce-dialog';
 *
 *     if ( await ask( { title: 'Delete this file?', accept: 'Delete', danger: true } ) ) { … }
 *
 * The look is at `:where()`, so a site's own rules win, and it follows the
 * admin's buttons (`button`, `button-primary`).
 */

import { linkStylesheet } from './dialog/ask.js';

linkStylesheet( new URL( '../css/dialog.css', import.meta.url ).href );

export {
	WORDS,
	ask,
	askFor,
	askForm,
	askBefore,
	askOnClick,
	tell,
} from './dialog/ask.js';
