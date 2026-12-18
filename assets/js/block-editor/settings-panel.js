/**
 * A block's settings in the sidebar, as core's blocks have theirs: a panel
 * with a menu that puts one setting, or all of them, back as they were.
 *
 *     h( SettingsPanel, { title: __( 'Totals', 'my-plugin' ) },
 *         h( Setting, { name: 'showTaxNote' },
 *             h( ToggleControl, { label: …, checked: …, onChange: … } )
 *         )
 *     );
 *
 * What a setting is when nobody has changed it is its attribute's
 * `default` in block.json, so no panel says it again. What in a panel is
 * no setting goes in PanelHelp (a line of words) or PanelNote (a notice, a
 * link).
 *
 * Source for a block's own build to import -- wp-scripts resolves the
 * `@wordpress/*` packages to the editor's -- not a script of its own:
 *
 *     import { SettingsPanel, Setting } from '…/sugarcommerce/fields/assets/js/block-editor/settings-panel';
 *
 * createElement rather than JSX, as the rest of the block editor's half.
 */
import {
	useBlockEditContext,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { getBlockType } from '@wordpress/blocks';
import {
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis -- What core's own blocks' panels are.
	__experimentalToolsPanel as ToolsPanel,
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis -- The same.
	__experimentalToolsPanelItem as ToolsPanelItem,
} from '@wordpress/components';
import { useViewportMatch } from '@wordpress/compose';
import { useDispatch, useSelect } from '@wordpress/data';
import { createElement as h } from '@wordpress/element';

/**
 * The panel's full width: it is a grid of two columns.
 */
const ACROSS = { gridColumn: '1 / -1' };

/**
 * Words in a panel, as core sets a control's help.
 */
const WORDS = { ...ACROSS, margin: 0, color: '#757575', fontSize: '12px' };

/**
 * The controls of one setting, as far apart as the panel's settings are.
 */
const TOGETHER = {
	display: 'grid',
	gridTemplateColumns: 'minmax(0, 1fr)',
	gap: '16px',
};

/**
 * Where a ToolsPanel's menu opens, as core's blocks place it: beside the
 * sidebar on a wide screen (block-library's useToolsPanelDropdownMenuProps,
 * not exported).
 *
 * @return {Object} The ToolsPanel's `dropdownMenuProps`.
 */
export function useToolsPanelDropdownMenuProps() {
	const isMobile = useViewportMatch( 'medium', '<' );

	return ! isMobile
		? { popoverProps: { placement: 'left-start', offset: 259 } }
		: {};
}

/**
 * Whether a setting has been changed: any of its attributes not what it is
 * when nobody has changed it, compared as the editor saves them.
 *
 * @param {Object}   attributes The block's attributes.
 * @param {Object}   usual      What they are when nobody has changed them.
 * @param {string[]} names      The setting's attributes.
 * @return {boolean} Whether it has.
 */
export function changed( attributes, usual, names ) {
	return names.some(
		( name ) =>
			JSON.stringify( attributes[ name ] ) !==
			JSON.stringify( usual[ name ] )
	);
}

/**
 * The block whose sidebar this is: its id, its attributes, what they are
 * when nobody has changed them, and how to change them.
 *
 * @return {{clientId: string, attributes: Object, initial: (names: string[]) => Object, change: (attributes: Object) => void}} It.
 */
function useThisBlock() {
	const { clientId, name: block } = useBlockEditContext();
	const attributes = useSelect(
		( select ) =>
			select( blockEditorStore ).getBlockAttributes( clientId ) || {},
		[ clientId ]
	);
	const { updateBlockAttributes } = useDispatch( blockEditorStore );
	const known = getBlockType( block )?.attributes || {};

	return {
		clientId,
		attributes,
		initial: ( names ) =>
			Object.fromEntries(
				names.map( ( name ) => [ name, known[ name ]?.default ] )
			),
		change: ( values ) => updateBlockAttributes( clientId, values ),
	};
}

/**
 * The panel. "Reset all" is one change, so one Undo brings it all back.
 *
 * @param {Object} props          The props.
 * @param {string} props.title    Its heading.
 * @param {*}      props.children Its settings.
 * @return {Element} The panel.
 */
export function SettingsPanel( { title, children } ) {
	const { clientId, change } = useThisBlock();
	const dropdownMenuProps = useToolsPanelDropdownMenuProps();

	return h(
		ToolsPanel,
		{
			label: title,
			resetAll: ( filters = [] ) =>
				change(
					Object.assign(
						{},
						...filters.map( ( filter ) => filter() )
					)
				),
			panelId: clientId,
			dropdownMenuProps,
		},
		children
	);
}

/**
 * One setting: a control, or several that make one setting together.
 *
 * @param {Object}          props           The props.
 * @param {string|string[]} props.name      Its attribute, or those it is
 *                                          kept in.
 * @param {string}          [props.label]   What the menu calls it; the
 *                                          control's own label by default.
 * @param {string[]}        [props.also]    Attributes put back with it that
 *                                          don't make it changed: a price,
 *                                          with the product it is of.
 * @param {() => void}      [props.onReset] What else putting it back does,
 *                                          for a control that remembers
 *                                          more than its attribute.
 * @param {*}               props.children  The control.
 * @return {Element} The setting.
 */
export function Setting( { name, label, also = [], onReset, children } ) {
	const { clientId, attributes, initial, change } = useThisBlock();
	const names = [ name ].flat();
	const usual = initial( names );
	const reset = () => {
		onReset?.();

		return initial( [ ...names, ...also ] );
	};

	return h(
		ToolsPanelItem,
		{
			label: label || children?.props?.label || '',
			hasValue: () => changed( attributes, usual, names ),
			onDeselect: () => change( reset() ),
			resetAllFilter: reset,
			isShownByDefault: true,
			panelId: clientId,
		},
		h( 'div', { style: TOGETHER }, children )
	);
}

/**
 * Something in a panel that is no setting: the panel's full width.
 *
 * @param {Object} props          The props.
 * @param {*}      props.children It.
 * @return {Element} It, across the panel.
 */
export function PanelNote( { children } ) {
	return h( 'div', { style: ACROSS }, children );
}

/**
 * A line of words in a panel: what the block shows, or where what it shows
 * is set.
 *
 * @param {Object} props          The props.
 * @param {*}      props.children The words.
 * @return {Element} The line.
 */
export function PanelHelp( { children } ) {
	return h( 'p', { style: WORDS }, children );
}
