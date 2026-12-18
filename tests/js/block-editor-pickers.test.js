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
	useRef: ( initial ) => ( { current: initial } ),
} ) );

vi.mock( '@wordpress/components', () => ( {
	Button: 'Button',
	ComboboxControl: 'ComboboxControl',
	FormTokenField: 'FormTokenField',
	SelectControl: 'SelectControl',
	Spinner: 'Spinner',
	TextControl: 'TextControl',
} ) );

vi.mock( '@wordpress/compose', () => ( { useDebounce: ( fn ) => fn } ) );
vi.mock( '@wordpress/html-entities', () => ( {
	decodeEntities: ( text ) => text.replace( /&amp;/g, '&' ),
} ) );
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
		const { idOf } = pickers.tokenNames( [
			{ id: 7, title: 'Drum kit' },
			{ id: 9, title: 'Bass' },
		] );

		expect(
			pickers.tokenIds(
				[ 'Drum Kit', { value: '#12' }, 'BASS', 'drum kit', 'nope' ],
				idOf
			)
		).toEqual( [ 7, 12, 9 ] );
	} );

	test( 'two records of one name are told apart by number', () => {
		const { nameOf, idOf } = pickers.tokenNames( [
			{ id: 3, title: 'Loops &amp; one-shots' },
			{ id: 4, title: 'Bass' },
			{ id: 5, title: 'Bass' },
		] );

		expect( nameOf( 3 ) ).toBe( 'Loops & one-shots' );
		expect( [ nameOf( 4 ), nameOf( 5 ) ] ).toEqual( [
			'Bass #4',
			'Bass #5',
		] );
		expect( nameOf( 99 ) ).toBe( '#99' );
		expect( idOf( 'bass #5' ) ).toBe( 5 );
		expect( idOf( 'Bass' ) ).toBeUndefined();
	} );
} );

describe( 'the record tokens', () => {
	const RECORDS = [
		{ id: 1, name: 'Drums' },
		{ id: 2, name: 'Bass' },
		{ id: 3, name: 'Keys' },
	];

	test( 'a list the caller has: offered but for the excluded, in its words', () => {
		const changed = vi.fn();
		const field = pickers.RecordTokens( {
			value: [ 2, 40 ],
			onChange: changed,
			label: 'Collections',
			records: RECORDS,
			help: 'In the order chosen.',
			exclude: 3,
		} );

		expect( field.type ).toBe( 'FormTokenField' );
		expect( field.props.value ).toEqual( [ 'Bass', '#40' ] );
		expect( field.props.suggestions ).toEqual( [ 'Drums', 'Bass' ] );
		expect( field.props.help ).toBe( 'In the order chosen.' );
		expect( field.props.onInputChange ).toBeUndefined();

		// Only a record there is, and never the excluded one.
		expect( field.props.__experimentalValidateInput( 'drums' ) ).toBe(
			true
		);
		expect( field.props.__experimentalValidateInput( 'Keys' ) ).toBe(
			false
		);
		expect( field.props.__experimentalValidateInput( '#77' ) ).toBe(
			false
		);

		// One chosen before and not found stays.
		field.props.onChange( [ 'Bass', '#40', 'drums', 'Keys' ] );
		expect( changed ).toHaveBeenCalledWith( [ 2, 40, 1 ] );
	} );

	test( 'a route is searched as somebody types', () => {
		const field = pickers.RecordTokens( {
			value: [],
			onChange: () => {},
			label: 'Products',
			route: '/x/v1/products',
		} );

		expect( typeof field.props.onInputChange ).toBe( 'function' );
	} );
} );

describe( 'the record combobox', () => {
	test( 'one record, from what the caller has, cleared to 0', () => {
		const changed = vi.fn();
		const search = vi.fn();
		const box = pickers.RecordCombobox( {
			value: 7,
			onChange: changed,
			label: 'Product',
			records: [ { id: 7, title: 'Tape &amp; dust' } ],
			search,
		} );

		expect( box.type ).toBe( 'ComboboxControl' );
		expect( box.props.value ).toBe( '7' );
		expect( box.props.options ).toEqual( [
			{ value: '7', label: 'Tape & dust' },
		] );
		expect( box.props.onFilterValueChange ).toBe( search );
		expect( box.props.allowReset ).toBe( true );

		// Two of one name are told apart.
		expect(
			pickers
				.RecordCombobox( {
					value: 0,
					onChange: () => {},
					label: 'Product',
					records: [
						{ id: 1, title: 'Loops' },
						{ id: 2, title: 'Loops' },
					],
				} )
				.props.options.map( ( option ) => option.label )
		).toEqual( [ 'Loops #1', 'Loops #2' ] );

		box.props.onChange( '9' );
		box.props.onChange( null );
		expect( changed.mock.calls ).toEqual( [ [ 9 ], [ 0 ] ] );
	} );

	test( 'none chosen is no value', () => {
		const box = pickers.RecordCombobox( {
			value: 0,
			onChange: () => {},
			label: 'Product',
			route: '/x/v1/products',
		} );

		expect( box.props.value ).toBeNull();
		expect( typeof box.props.onFilterValueChange ).toBe( 'function' );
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
