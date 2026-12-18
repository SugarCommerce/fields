/**
 * A block's settings panel (block-editor/settings-panel.js): what a
 * setting reads as changed, what putting one or all back writes, and the
 * panel's labels -- against stand-ins for the editor's packages (elements
 * recorded as plain objects, the block and its type from a table).
 */
import { beforeAll, beforeEach, describe, expect, test, vi } from 'vitest';

// The block whose sidebar it is, and what its type says.
const block = {
	attributes: {},
	written: [],
	type: {
		attributes: {
			showNote: { default: true },
			columns: { default: 3 },
			product: { default: 0 },
			price: { default: 0 },
			order: { default: [ 'a', 'b' ] },
		},
	},
};

vi.mock( '@wordpress/element', () => ( {
	createElement: ( type, props, ...children ) => ( {
		type,
		props: Object.assign( {}, props, {
			children: 1 === children.length ? children[ 0 ] : children,
		} ),
	} ),
} ) );

vi.mock( '@wordpress/components', () => ( {
	__experimentalToolsPanel: 'ToolsPanel',
	__experimentalToolsPanelItem: 'ToolsPanelItem',
} ) );

vi.mock( '@wordpress/block-editor', () => ( {
	useBlockEditContext: () => ( { clientId: 'b1', name: 'my/block' } ),
	store: 'core/block-editor',
} ) );

vi.mock( '@wordpress/blocks', () => ( {
	getBlockType: () => block.type,
} ) );

vi.mock( '@wordpress/data', () => ( {
	useSelect: ( read ) =>
		read( () => ( { getBlockAttributes: () => block.attributes } ) ),
	useDispatch: () => ( {
		updateBlockAttributes: ( id, values ) =>
			block.written.push( [ id, values ] ),
	} ),
} ) );

vi.mock( '@wordpress/compose', () => ( { useViewportMatch: () => false } ) );

let panel;

beforeAll( async () => {
	panel = await import( '../../assets/js/block-editor/settings-panel.js' );
} );

beforeEach( () => {
	block.attributes = {};
	block.written = [];
} );

describe( 'a setting', () => {
	test( 'is changed when an attribute is not its default', () => {
		const usual = { showNote: true, order: [ 'a', 'b' ] };

		expect(
			panel.changed( { showNote: true }, usual, [ 'showNote' ] )
		).toBe( false );
		expect(
			panel.changed( { showNote: false }, usual, [ 'showNote' ] )
		).toBe( true );
		// A list is compared by what is in it.
		expect(
			panel.changed( { order: [ 'a', 'b' ] }, usual, [ 'order' ] )
		).toBe( false );
		expect(
			panel.changed( { order: [ 'b', 'a' ] }, usual, [ 'order' ] )
		).toBe( true );
	} );

	test( 'says so, and is put back with what goes with it', () => {
		const onReset = vi.fn();

		block.attributes = { product: 12, price: 40, columns: 3 };

		const item = panel.Setting( {
			name: 'product',
			also: [ 'price' ],
			onReset,
			children: { props: { label: 'Product' } },
		} );

		expect( item.type ).toBe( 'ToolsPanelItem' );
		expect( item.props.label ).toBe( 'Product' );
		expect( item.props.panelId ).toBe( 'b1' );
		expect( item.props.isShownByDefault ).toBe( true );
		expect( item.props.hasValue() ).toBe( true );

		item.props.onDeselect();

		expect( onReset ).toHaveBeenCalledOnce();
		expect( block.written ).toEqual( [
			[ 'b1', { product: 0, price: 0 } ],
		] );
	} );

	test( 'kept in several attributes is changed when any of them is', () => {
		block.attributes = { columns: 3, showNote: false };

		const item = panel.Setting( {
			name: [ 'columns', 'showNote' ],
			label: 'Layout',
			children: {},
		} );

		expect( item.props.label ).toBe( 'Layout' );
		expect( item.props.hasValue() ).toBe( true );
		expect( item.props.resetAllFilter() ).toEqual( {
			columns: 3,
			showNote: true,
		} );
	} );
} );

describe( 'the panel', () => {
	test( '"Reset all" is one change', () => {
		const shown = panel.SettingsPanel( { title: 'Totals', children: [] } );

		expect( shown.type ).toBe( 'ToolsPanel' );
		expect( shown.props.label ).toBe( 'Totals' );
		expect( shown.props.dropdownMenuProps ).toEqual( {
			popoverProps: { placement: 'left-start', offset: 259 },
		} );

		shown.props.resetAll( [
			() => ( { columns: 3 } ),
			() => ( { showNote: true } ),
		] );

		expect( block.written ).toEqual( [
			[ 'b1', { columns: 3, showNote: true } ],
		] );
	} );

	test( 'words and notes go across it', () => {
		expect(
			panel.PanelHelp( { children: 'Set on the shop page.' } )
		).toMatchObject( {
			type: 'p',
			props: { style: { gridColumn: '1 / -1' } },
		} );
		expect( panel.PanelNote( { children: 'x' } ) ).toMatchObject( {
			type: 'div',
			props: { style: { gridColumn: '1 / -1' } },
		} );
	} );
} );
