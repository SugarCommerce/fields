/**
 * SugarCommerce Fields: every field type's control.
 *
 * Registered as `{prefix}` (Assets::register()), loaded wherever a field
 * set is drawn -- a settings page, a metabox, a term or profile screen,
 * quick and bulk edit, a panel, a public form -- and on a public form with
 * nothing of wp-admin's. Publishes its modules while it runs (lib/kit.js),
 * as `window.SugarCommerceFields[ handle ].modules` -- its own build's
 * entry, never a page global another copy would overwrite -- then starts
 * every module on the document when it is ready and once more when the
 * page has loaded.
 *
 * Two conventions run through it.
 *
 * Configuration is resolved per build, from the id WordPress stamps on the
 * script element, not from a bare global (lib/config.js).
 *
 * Every control that can be dragged can also be operated from the keyboard.
 * That is not a fallback for when the script fails — a drag-only control
 * cannot be reordered without a mouse at all, and it is the half these
 * widgets usually ship without.
 */

import domReady from '@wordpress/dom-ready';

import Accordion from './fields/structure/accordion';
import ActionButton from './fields/actions/action-button';
import Address from './fields/choices/address';
import Attachments from './fields/media/attachments';
import Clipboard from './fields/actions/copy-button';
import CodeEditor from './fields/inputs/code-editor';
import CodeGenerator from './fields/inputs/code-generator';
import ColorField from './fields/inputs/color-field';
import ColorPicker from './fields/inputs/color-picker';
import Combobox from './fields/choices/combobox';
import Conditions from './fields/structure/conditions';
import Counter from './fields/inputs/counter';
import EmailPanel from './fields/structure/email-panel';
import Embed from './fields/media/embed';
import Folds from './fields/structure/folds';
import Gallery from './fields/media/gallery';
import IconPicker from './fields/media/icon-picker';
import Location from './fields/choices/location';
import Media from './fields/media/media';
import Money from './fields/inputs/money';
import PanelTabs from './fields/structure/panel-tabs';
import OptionsBy from './fields/choices/options-by';
import OptionsFrom from './fields/choices/options-from';
import PasswordRemove from './fields/inputs/password-remove';
import PasswordReveal from './fields/inputs/password-reveal';
import Range from './fields/inputs/range';
import Region from './fields/choices/region';
import Reorder from './fields/structure/reorder';
import Repeater from './fields/structure/repeater';
import SettingsBar from './fields/structure/settings-bar';
import Slug from './fields/inputs/slug';
import Preview from './fields/structure/preview';
import TagModal from './fields/choices/tag-modal';
import Tags from './fields/choices/tags';
import Toggle from './fields/choices/toggle';
import Tooltip from './fields/structure/tooltip';
import Wysiwyg from './fields/inputs/wysiwyg';
import WordsBy from './fields/choices/words-by';
import FrontForm from './forms/front-form';
import Guard from './forms/guard';
import { config, icon, t } from './lib/config';
import { announce, bound, claim, sibling, swapIcon } from './lib/dom';
import { kit } from './lib/kit';
import { destroy, init } from './lib/lifecycle';
import { request } from './lib/request';
import Snackbar from './lib/snackbar';

// In the order they have always been published: init() starts them in an
// order of its own (lib/lifecycle.js), and destroy() asks them in this one.
Object.assign( kit, {
	Conditions,
	Range,
	Toggle,
	Clipboard,
	CodeGenerator,
	announce,
	bound,
	claim,
	sibling,
	t,
	icon,
	swapIcon,
	config,
	request,
	Combobox,
	Reorder,
	CodeEditor,
	Wysiwyg,
	ColorPicker,
	ColorField,
	IconPicker,
	PanelTabs,
	TagModal,
	EmailPanel,
	Tooltip,
	ActionButton,
	Repeater,
	Media,
	Attachments,
	Gallery,
	Tags,
	Money,
	Region,
	PasswordReveal,
	PasswordRemove,
	OptionsBy,
	OptionsFrom,
	WordsBy,
	Counter,
	Accordion,
	Folds,
	SettingsBar,
	Slug,
	Preview,
	Location,
	Embed,
	Address,
	Guard,
	FrontForm,
	Snackbar,
	init,
	destroy,
} );

// Into this build's own entry, beside its configuration (lib/config.js).
config.modules = kit;

domReady( () => init( document ) );

// Run once more when everything has loaded. Each module marks what it has
// bound, so this rebinds nothing — it only picks up a control whose
// library was not there the first time. Belt and braces: the failure mode
// when a jQuery plugin has not loaded yet is that the field silently
// stays a plain input, with nothing in the console to explain it.
window.addEventListener( 'load', () => init( document ) );
