/**
 * Choosers for a block's settings that read a REST route: records chosen
 * one by one in an order, records chosen as tokens by name, one found by
 * searching, and one chosen from a list. Each asks the route as the
 * editor's user (apiFetch), asks again for what is already chosen so its
 * name shows when a search would not find it, and shows only the newest
 * answer. A block that needs the records for more than the chooser -- a
 * product's prices -- asks once (useRecordSearch) and hands them over.
 *
 * Source for a block's own build to import -- wp-scripts resolves the
 * `@wordpress/*` packages to the editor's -- not a script of its own:
 *
 *     import { RecordTokens } from '…/sugarcommerce/fields/assets/js/block-editor/pickers';
 *
 * What a record is called and how it is drawn are the caller's (`toItem`,
 * `renderItem`), and so are the words (`labels`, English when left out).
 *
 * The ordered picker's layout is pickers.css, which a build using it
 * imports beside it -- `import '…/block-editor/pickers.css'` -- to put it in
 * the block's editor stylesheet; the other choosers are the editor's own
 * controls and need none, so a build with only those carries none.
 * createElement rather than JSX, as the rest of the block editor's half.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	ComboboxControl,
	FormTokenField,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import {
	createElement as h,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { chevronDown, chevronUp, closeSmall, plus } from '@wordpress/icons';
import { addQueryArgs } from '@wordpress/url';

import { moved } from './order';

export { moved };

/**
 * Ask a route, and keep its answer while the question stands.
 *
 * @param {string|null}  path   What to ask; null to ask nothing.
 * @param {Object|Array} [none] The answer until there is one.
 * @return {{data: (Object|Array), loading: boolean, failed: boolean}} The answer.
 */
export function useFetched( path, none = null ) {
	const [ state, setState ] = useState( {
		data: none,
		loading: false,
		failed: false,
	} );

	useEffect( () => {
		let stale = false;

		if ( ! path ) {
			setState( { data: none, loading: false, failed: false } );

			return undefined;
		}

		setState( ( was ) => ( { ...was, loading: true } ) );

		apiFetch( { path } )
			.then( ( data ) => {
				if ( ! stale ) {
					setState( { data, loading: false, failed: false } );
				}
			} )
			.catch( () => {
				if ( ! stale ) {
					setState( { data: none, loading: false, failed: true } );
				}
			} );

		return () => {
			stale = true;
		};
		// `none` is a fresh empty value each time; the path is the question.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ path ] );

	return state;
}

/**
 * The records an answer holds: the answer itself when it is a list, else
 * the list under a key.
 *
 * @param {*}      data The answer.
 * @param {string} key  Where the list is in an object ('' for the answer itself).
 * @return {Object[]} The records.
 */
export function recordsIn( data, key = '' ) {
	const list = key && data && ! Array.isArray( data ) ? data[ key ] : data;

	return Array.isArray( list ) ? list : [];
}

/**
 * Records from several answers, by id, the first of each kept.
 *
 * @param {Object[][]} lists  The answers' records.
 * @param {Function}   [toId] A record's id (`record.id`, as a number).
 * @return {Map<number, Object>} The records by id.
 */
export function byId( lists, toId = ( record ) => Number( record.id ) ) {
	const map = new Map();

	lists.flat().forEach( ( record ) => {
		const id = toId( record );

		if ( ! map.has( id ) ) {
			map.set( id, record );
		}
	} );

	return map;
}

/**
 * A record's name, as a chooser shows it when the caller says nothing:
 * its title or its name, with `&amp;` and the like read as what they are.
 *
 * @param {Object} record The record.
 * @return {string} Its name.
 */
export const recordName = ( record ) =>
	decodeEntities( String( record.title ?? record.name ?? '' ) );

/**
 * The words each record is a token as, and the record some words name.
 *
 * A record is its name, with its number after it where another has the
 * same name ("Drum kit #12"), and a record not among them is its number
 * ("#12"), so one chosen before and no longer found is kept.
 *
 * @param {Object[]} records  The records known.
 * @param {Function} [toName] A record's name (recordName).
 * @return {{nameOf: (id: number) => string, idOf: (words: string) => (number|undefined)}} Both ways.
 */
export function tokenNames( records, toName = recordName ) {
	const names = new Map(
		records.map( ( record ) => [ Number( record.id ), toName( record ) ] )
	);
	const count = new Map();

	names.forEach( ( name ) =>
		count.set( name, ( count.get( name ) || 0 ) + 1 )
	);

	const nameOf = ( id ) => {
		const name = names.get( id );

		if ( undefined === name ) {
			return `#${ id }`;
		}

		return count.get( name ) > 1 ? `${ name } #${ id }` : name;
	};
	const ids = new Map(
		Array.from( names.keys(), ( id ) => [ nameOf( id ).toLowerCase(), id ] )
	);

	return {
		nameOf,
		idOf: ( words ) => {
			const text = String( words ).trim();

			if ( /^#\d+$/.test( text ) ) {
				return Number( text.slice( 1 ) );
			}

			return ids.get( text.toLowerCase() );
		},
	};
}

/**
 * The ids some tokens name.
 *
 * @param {Array<string|{value: string}>}         tokens The tokens.
 * @param {(words: string) => (number|undefined)} idOf   The record some words name (tokenNames).
 * @return {number[]} The ids, once each, in order.
 */
export function tokenIds( tokens, idOf ) {
	const ids = [];

	tokens.forEach( ( token ) => {
		const id = idOf( 'string' === typeof token ? token : token.value );

		if ( id && ! ids.includes( id ) ) {
			ids.push( id );
		}
	} );

	return ids;
}

/**
 * Search a route as somebody types, and keep the records chosen known.
 *
 * @param {string|null}     route              The route: searched with `search` and `per_page`, read by `include`; null to ask nothing.
 * @param {Object}          [options]          How.
 * @param {number|number[]} [options.chosen]   The record or records chosen, asked for by id.
 * @param {string}          [options.listKey]  Where the records are in the route's answer ('' for the answer).
 * @param {number}          [options.perPage]  How many a search finds (20).
 * @param {number}          [options.debounce] How long typing pauses before a search (250 ms).
 * @return {{records: Object[], found: Object[], search: (term: string) => void, loading: boolean, failed: boolean}}
 *         Every record seen so far, so a name stays known -- and two of one
 *         name stay told apart -- whatever is searched next; what the search
 *         found; how to search.
 */
export function useRecordSearch(
	route,
	{ chosen = [], listKey = '', perPage = 20, debounce = 250 } = {}
) {
	const [ term, setTerm ] = useState( '' );
	const search = useDebounce( setTerm, debounce );
	const ids = ( Array.isArray( chosen ) ? chosen : [ chosen ] )
		.map( Number )
		.filter( Boolean );

	const found = useFetched(
		route
			? addQueryArgs( route, { search: term, per_page: perPage } )
			: null
	);

	// One chosen before may not be among the first matches; a route gives
	// at most 100 at a time.
	const known = useFetched(
		route && ids.length
			? addQueryArgs( route, {
					include: ids.join( ',' ),
					per_page: Math.min( 100, ids.length ),
				} )
			: null
	);
	const foundList = recordsIn( found.data, listKey );
	const seen = useRef( new Map() );
	const records = useMemo(
		() => {
			byId( [ foundList, recordsIn( known.data, listKey ) ] ).forEach(
				( record, id ) => seen.current.set( id, record )
			);

			return Array.from( seen.current.values() );
		},
		// eslint-disable-next-line react-hooks/exhaustive-deps
		[ found.data, known.data ]
	);

	return {
		records,
		found: foundList,
		search,
		loading: found.loading || known.loading,
		failed: found.failed,
	};
}

/** The ordered picker's words, unless the caller gives its own. */
export const ORDERED_LABELS = {
	find: 'Find',
	help: '',
	moveUp: 'Move up',
	moveDown: 'Move down',
	remove: 'Remove',
	add: 'Add',
	added: 'Added',
	loading: 'Loading…',
	gone: 'Not there any more: it will not show.',
	none: 'Nothing yet.',
	noMatch: 'Nothing matches that.',
	failed: 'This list could not be loaded.',
};

/**
 * Choose records one by one, in an order: search the route, add, move up
 * and down, remove.
 *
 * @param {Object}                  props             The props.
 * @param {number[]}                props.value       The chosen records' ids, in order.
 * @param {(ids: number[]) => void} props.onChange    Given the new list.
 * @param {string}                  props.route       The route: searched with `search` and `per_page`, read by `include`.
 * @param {Function}                props.renderItem  A record, drawn: `( record ) => element`.
 * @param {string}                  [props.listKey]   Where the records are in the route's answer ('' for the answer).
 * @param {number}                  [props.perPage]   How many a search shows (20).
 * @param {number}                  [props.debounce]  How long typing pauses before a search (300 ms).
 * @param {Object}                  [props.labels]    The words (ORDERED_LABELS).
 * @param {string}                  [props.className] A class beside the wrapper's own (`sugarcommerce-ordered-picker`).
 * @return {Element} The chooser.
 */
export function OrderedPicker( {
	value,
	onChange,
	route,
	renderItem,
	listKey = '',
	perPage = 20,
	debounce = 300,
	labels = {},
	className = '',
} ) {
	const words = { ...ORDERED_LABELS, ...labels };
	const base = 'sugarcommerce-ordered-picker';
	const [ typed, setTyped ] = useState( '' );
	const [ term, setTerm ] = useState( '' );
	const settle = useDebounce( setTerm, debounce );
	const ids = value.filter( Boolean );

	const found = useFetched(
		addQueryArgs( route, { search: term, per_page: perPage } )
	);
	const chosen = useFetched(
		ids.length ? addQueryArgs( route, { include: ids } ) : null
	);
	const foundList = recordsIn( found.data, listKey );
	const records = useMemo(
		() => byId( [ foundList, recordsIn( chosen.data, listKey ) ] ),
		// eslint-disable-next-line react-hooks/exhaustive-deps
		[ found.data, chosen.data ]
	);

	if ( found.failed && chosen.failed ) {
		return h(
			'p',
			{ className: 'components-base-control__help' },
			words.failed
		);
	}

	const action = ( icon, label, onClick, disabled = false ) =>
		h( Button, {
			size: 'small',
			icon,
			label,
			disabled,
			accessibleWhenDisabled: true,
			onClick,
		} );

	return h(
		'div',
		{ className: [ base, className ].filter( Boolean ).join( ' ' ) },
		ids.length > 0 &&
			h(
				'ol',
				{ className: `${ base }__chosen` },
				ids.map( ( id, index ) => {
					const record = records.get( id );

					return h(
						'li',
						{ key: id },
						record
							? renderItem( record )
							: h(
									'span',
									{ className: `${ base }__missing` },
									chosen.loading ? words.loading : words.gone
								),
						h(
							'span',
							{ className: `${ base }__actions` },
							action(
								chevronUp,
								words.moveUp,
								() => onChange( moved( ids, index, -1 ) ),
								0 === index
							),
							action(
								chevronDown,
								words.moveDown,
								() => onChange( moved( ids, index, 1 ) ),
								ids.length - 1 === index
							),
							action( closeSmall, words.remove, () =>
								onChange(
									ids.filter( ( other ) => other !== id )
								)
							)
						)
					);
				} )
			),
		h( TextControl, {
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
			type: 'search',
			label: words.find,
			help: words.help || undefined,
			value: typed,
			onChange: ( next ) => {
				setTyped( next );
				settle( next );
			},
		} ),
		found.loading && h( Spinner ),
		h(
			'ul',
			{ className: `${ base }__found` },
			foundList.map( ( record ) => {
				const id = Number( record.id );
				const added = ids.includes( id );

				return h(
					'li',
					{ key: id },
					renderItem( record ),
					action(
						plus,
						added ? words.added : words.add,
						() => onChange( [ ...ids, id ] ),
						added
					)
				);
			} ),
			! found.loading &&
				! foundList.length &&
				h(
					'li',
					{ className: `${ base }__none` },
					term ? words.noMatch : words.none
				)
		)
	);
}

/**
 * Choose records by typing their names, as tokens, kept in the order
 * chosen.
 *
 * From a route searched as somebody types, or from every record the caller
 * already has (`records`: a short list asked for once).
 *
 * @param {Object}                  props               The props.
 * @param {number[]}                props.value         The chosen records' ids.
 * @param {(ids: number[]) => void} props.onChange      Given the new list.
 * @param {string}                  props.label         The control's label.
 * @param {string}                  [props.route]       The route: searched with `search` and `per_page`, read by `include` (comma-separated).
 * @param {Object[]}                [props.records]     Every record there is, in place of a route.
 * @param {Function}                [props.toName]      A record's name (recordName).
 * @param {string}                  [props.help]        Said under it.
 * @param {string}                  [props.placeholder] Said in it while it is empty.
 * @param {number|number[]}         [props.exclude]     A record never offered: the one being edited.
 * @param {string}                  [props.listKey]     Where the records are in the route's answer ('' for the answer).
 * @param {number}                  [props.perPage]     How many suggestions (20).
 * @param {number}                  [props.debounce]    How long typing pauses before a search (250 ms).
 * @return {Element} The chooser.
 */
export function RecordTokens( {
	value,
	onChange,
	label,
	route = '',
	records: given = null,
	toName = recordName,
	help = '',
	placeholder,
	exclude = [],
	listKey = '',
	perPage = 20,
	debounce = 250,
} ) {
	const searched = useRecordSearch( given ? null : route, {
		chosen: value,
		listKey,
		perPage,
		debounce,
	} );
	const all = given || searched.records;
	const offered = given || searched.found;
	const skip = [].concat( exclude ).map( Number );
	const { nameOf, idOf } = useMemo(
		() => tokenNames( all, toName ),
		// eslint-disable-next-line react-hooks/exhaustive-deps
		[ all ]
	);
	// Only a record found may be added; one chosen before stays, found or
	// not.
	const allowed = ( words ) => {
		const id = idOf( words );

		return (
			!! id &&
			! skip.includes( id ) &&
			all.some( ( record ) => Number( record.id ) === id )
		);
	};

	return h( FormTokenField, {
		__next40pxDefaultSize: true,
		__nextHasNoMarginBottom: true,
		__experimentalExpandOnFocus: true,
		__experimentalAutoSelectFirstMatch: true,
		label,
		help: help || undefined,
		placeholder,
		value: value.map( ( id ) => nameOf( Number( id ) ) ),
		suggestions: offered
			.map( ( record ) => Number( record.id ) )
			.filter( ( id ) => ! skip.includes( id ) )
			.map( nameOf ),
		onInputChange: given ? undefined : searched.search,
		__experimentalValidateInput: allowed,
		onChange: ( tokens ) =>
			onChange(
				tokenIds( tokens, idOf ).filter(
					( id ) => ! skip.includes( id )
				)
			),
	} );
}

/**
 * Choose one record by searching for it, or none.
 *
 * Searches the route itself, or is handed what a block already asked for
 * (useRecordSearch) -- `records` and `search` -- where the block needs the
 * records too. Two records of one name show their numbers.
 *
 * @param {Object}                 props              The props.
 * @param {number}                 props.value        The chosen record, or 0.
 * @param {(id: number) => void}   props.onChange     Given the new one (0 when cleared).
 * @param {string}                 props.label        The control's label.
 * @param {string}                 [props.route]      The route: searched with `search` and `per_page`, read by `include`.
 * @param {Object[]}               [props.records]    The records to choose among, in place of a route.
 * @param {(term: string) => void} [props.search]     Told what is typed, with `records`.
 * @param {Function}               [props.toName]     A record's name (recordName).
 * @param {string}                 [props.help]       Said under it.
 * @param {boolean}                [props.allowReset] Whether it can be cleared (true).
 * @param {string}                 [props.listKey]    Where the records are in the route's answer ('' for the answer).
 * @param {number}                 [props.perPage]    How many a search finds (20).
 * @param {number}                 [props.debounce]   How long typing pauses before a search (250 ms).
 * @return {Element} The chooser.
 */
export function RecordCombobox( {
	value,
	onChange,
	label,
	route = '',
	records: given = null,
	search = null,
	toName = recordName,
	help = '',
	allowReset = true,
	listKey = '',
	perPage = 20,
	debounce = 250,
} ) {
	const searched = useRecordSearch( given ? null : route, {
		chosen: value,
		listKey,
		perPage,
		debounce,
	} );
	const all = given || searched.records;
	const { nameOf } = useMemo(
		() => tokenNames( all, toName ),
		// eslint-disable-next-line react-hooks/exhaustive-deps
		[ all ]
	);

	return h( ComboboxControl, {
		__next40pxDefaultSize: true,
		__nextHasNoMarginBottom: true,
		label,
		help: help || undefined,
		value: value ? String( value ) : null,
		// Two of one name are told apart by number, as the tokens are.
		options: all.map( ( record ) => ( {
			value: String( record.id ),
			label: nameOf( Number( record.id ) ),
		} ) ),
		onFilterValueChange: given ? search || undefined : searched.search,
		onChange: ( next ) => onChange( next ? Number( next ) : 0 ),
		allowReset,
	} );
}

/**
 * Choose one record from all a route lists, or none.
 *
 * @param {Object}               props             The props.
 * @param {number}               props.value       The chosen record, or 0.
 * @param {(id: number) => void} props.onChange    Given the new one (0 for none).
 * @param {string}               props.route       The route, listing every record.
 * @param {string}               props.label       The control's label.
 * @param {string}               [props.noneLabel] The "none" choice's words ('None'); '' for no such choice.
 * @param {Function}             [props.toName]    A record's name (recordName).
 * @param {string}               [props.listKey]   Where the records are in the route's answer ('' for the answer).
 * @return {Element} The chooser.
 */
export function RecordSelect( {
	value,
	onChange,
	route,
	label,
	noneLabel = 'None',
	toName = recordName,
	listKey = '',
} ) {
	const found = useFetched( route );
	const options = recordsIn( found.data, listKey ).map( ( record ) => ( {
		value: String( record.id ),
		label: toName( record ),
	} ) );

	return h( SelectControl, {
		__next40pxDefaultSize: true,
		__nextHasNoMarginBottom: true,
		label,
		value: String( value || 0 ),
		options: noneLabel
			? [ { value: '0', label: noneLabel }, ...options ]
			: options,
		onChange: ( next ) => onChange( Number( next ) || 0 ),
	} );
}
