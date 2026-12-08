/**
 * The block editor's choosers (block-editor/pickers.js): what they work out
 * of a route's answers -- the records in an answer, records by id across
 * answers, a move, the ids typed tokens name -- and the chooser drawn from
 * them, against stand-ins for the editor's packages (elements recorded as
 * plain objects, hooks answering from a table).
 */
import { beforeAll, describe, expect, test, vi } from 'vitest';

vi.mock( '@wordpress/element', () => ( {
	createElement: ( type, props, ...children ) => ( {
		type,
		props: Object.assign( {}, props, { children: children.flat() } ),
	} ),
	// A route's answer is there at once, from the table.
	useState: ( initial ) => [ initial, () => {} ],
	useEffect: () => {},
	useMemo: ( make ) => make(),
} ) );

vi.mock( '@wordpress/components', () => ( {
	Button: 'Button',
	FormTokenField: 'FormTokenField',
	SelectControl: 'SelectControl',
	Spinner: 'Spinner',
	TextControl: 'TextControl',
} ) );

vi.mock( '@wordpress/compose', () => ( { useDebounce: ( fn ) => fn } ) );
vi.mock( '@wordpress/icons', () => ( {
	chevronDown: 'down',
	chevronUp: 'up',
	closeSmall: 'x',
	plus: '+',
} ) );
vi.mock( '@wordpress/api-fetch', () => ( {
	default: () => new Promise( () => {} ),
} ) );
vi.mock( '@wordpress/url', () => ( {
	addQueryArgs: ( path, args ) =>
		path + '?' + new URLSearchParams( args ).toString(),
} ) );

let pickers;

beforeAll( async () => {
	pickers = await import( '../../assets/js/block-editor/pickers.js' );
} );

/**
 * Every element in a tree, depth first.
 *
 * @param {*} node The tree.
 * @return {Object[]} Its elements.
 */
function walk( node ) {
	if ( ! node || 'object' !== typeof node ) {
		return [];
	}

	if ( Array.isArray( node ) ) {
		return node.flatMap( walk );
	}

	return [ node, ...walk( node.props?.children ) ];
}

describe( 'what the choosers work out', () => {
	test( 'the records in an answer: a list, or a list under a key', () => {
		expect( pickers.recordsIn( [ { id: 1 } ] ) ).toEqual( [ { id: 1 } ] );
		expect(
			pickers.recordsIn( { reviews: [ { id: 2 } ] }, 'reviews' )
		).toEqual( [ { id: 2 } ] );
		expect( pickers.recordsIn( null, 'reviews' ) ).toEqual( [] );
		expect( pickers.recordsIn( { reviews: 'no' }, 'reviews' ) ).toEqual(
			[]
		);
	} );

	test( 'records by id across answers, the first of each kept', () => {
		const map = pickers.byId( [
			[ { id: '3', title: 'found' } ],
			[
				{ id: 3, title: 'chosen' },
				{ id: 4, title: 'other' },
			],
		] );

		expect( [ ...map.keys() ] ).toEqual( [ 3, 4 ] );
		expect( map.get( 3 ).title ).toBe( 'found' );
	} );

	test( 'a move within the list, and none past its ends', () => {
		expect( pickers.moved( [ 1, 2, 3 ], 2, -1 ) ).toEqual( [ 1, 3, 2 ] );
		expect( pickers.moved( [ 1, 2, 3 ], 0, 1 ) ).toEqual( [ 2, 1, 3 ] );
		expect( pickers.moved( [ 1, 2, 3 ], 0, -1 ) ).toEqual( [ 1, 2, 3 ] );
		expect( pickers.moved( [ 1, 2, 3 ], 2, 1 ) ).toEqual( [ 1, 2, 3 ] );
	} );

	test( 'the ids tokens name: by name in any case, or #id, once each', () => {
		const byName = new Map( [
			[ 'drum kit', 7 ],
			[ 'bass', 9 ],
		] );

		expect(
			pickers.tokenIds(
				[ 'Drum Kit', { value: '#12' }, 'BASS', 'drum kit', 'nope' ],
				byName
			)
		).toEqual( [ 7, 12, 9 ] );
	} );
} );

describe( 'the record select', () => {
	test( 'offers none, then each record by the caller’s name for it', () => {
		const changed = vi.fn();
		const select = pickers.RecordSelect( {
			value: 0,
			onChange: changed,
			route: '/x/v1/collections',
			label: 'Collection',
			noneLabel: 'Any',
		} );

		expect( select.type ).toBe( 'SelectControl' );
		expect( select.props.options ).toEqual( [
			{ value: '0', label: 'Any' },
		] );

		select.props.onChange( '5' );
		select.props.onChange( '' );
		expect( changed.mock.calls ).toEqual( [ [ 5 ], [ 0 ] ] );
	} );
} );

describe( 'the ordered picker', () => {
	test( 'lists what is chosen with its moves, in the caller’s words', () => {
		const changed = vi.fn();
		const tree = pickers.OrderedPicker( {
			value: [ 4, 0, 8 ],
			onChange: changed,
			route: '/x/v1/reviews',
			listKey: 'reviews',
			renderItem: ( record ) => record.title,
			labels: { moveUp: 'Up', remove: 'Take out' },
			className: 'myshop-picker',
		} );
		const buttons = walk( tree ).filter(
			( element ) => 'Button' === element.type
		);

		// Two chosen (the 0 is dropped), three actions each.
		expect( buttons ).toHaveLength( 6 );
		expect( buttons[ 0 ].props.label ).toBe( 'Up' );
		expect( buttons[ 0 ].props.disabled ).toBe( true );
		expect( buttons[ 4 ].props.disabled ).toBe( true );
		expect( buttons[ 2 ].props.label ).toBe( 'Take out' );

		buttons[ 1 ].props.onClick();
		buttons[ 2 ].props.onClick();
		expect( changed.mock.calls ).toEqual( [ [ [ 8, 4 ] ], [ [ 8 ] ] ] );

		expect( tree.props.className ).toBe(
			'sugarcommerce-ordered-picker myshop-picker'
		);
		expect(
			walk( tree ).some(
				( element ) =>
					'sugarcommerce-ordered-picker__none' ===
					element.props?.className
			)
		).toBe( true );
	} );
} );
