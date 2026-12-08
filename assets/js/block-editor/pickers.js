/**
 * Choosers for a block's settings that read a REST route: records chosen
 * one by one in an order, records chosen as tokens by name, and one chosen
 * from a list. Each asks the route as the editor's user (apiFetch), asks
 * again for what is already chosen so its name shows when a search would
 * not find it, and shows only the newest answer.
 *
 * Source for a block's own build to import -- wp-scripts resolves the
 * `@wordpress/*` packages to the editor's -- not a script of its own:
 *
 *     import { RecordTokens } from '…/sugarcommerce/fields/assets/js/block-editor/pickers';
 *
 * What a record is called and how it is drawn are the caller's (`toItem`,
 * `renderItem`), and so are the words (`labels`, English when left out).
 *
 * The ordered picker's layout is pickers.css, which the importing build
 * puts in the block's editor stylesheet. createElement rather than JSX, as
 * the rest of the block editor's half.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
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
	useState,
} from '@wordpress/element';
import { chevronDown, chevronUp, closeSmall, plus } from '@wordpress/icons';
import { addQueryArgs } from '@wordpress/url';

import './pickers.css';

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

/**
 * The ids some tokens name: a name known by `byName`, or `#12`.
 *
 * @param {Array<string|{value: string}>} tokens The tokens.
 * @param {Map<string, number>}           byName Lower-cased name => id.
 * @return {number[]} The ids, once each, in order.
 */
export function tokenIds( tokens, byName ) {
	const ids = [];

	tokens.forEach( ( token ) => {
		const name = 'string' === typeof token ? token : token.value;
		const id = name.startsWith( '#' )
			? Number( name.slice( 1 ) )
			: byName.get( name.toLowerCase() );

		if ( id && ! ids.includes( id ) ) {
			ids.push( id );
		}
	} );

	return ids;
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
 * Choose records by typing their names, as tokens.
 *
 * @param {Object}                  props            The props.
 * @param {number[]}                props.value      The chosen records' ids.
 * @param {(ids: number[]) => void} props.onChange   Given the new list.
 * @param {string}                  props.route      The route: searched with `search` and `per_page`, read by `include` (comma-separated).
 * @param {string}                  props.label      The control's label.
 * @param {Function}                [props.toName]   A record's name (`record.title`, or `record.name`).
 * @param {string}                  [props.listKey]  Where the records are in the route's answer ('' for the answer).
 * @param {number}                  [props.perPage]  How many suggestions (20).
 * @param {number}                  [props.debounce] How long typing pauses before a search (250 ms).
 * @return {Element} The chooser.
 */
export function RecordTokens( {
	value,
	onChange,
	route,
	label,
	toName = ( record ) => String( record.title ?? record.name ?? '' ),
	listKey = '',
	perPage = 20,
	debounce = 250,
} ) {
	const [ term, setTerm ] = useState( '' );
	const settle = useDebounce( setTerm, debounce );
	const found = useFetched(
		addQueryArgs( route, { search: term, per_page: perPage } )
	);
	const chosen = useFetched(
		value.length
			? addQueryArgs( route, { include: value.join( ',' ) } )
			: null
	);
	const foundList = recordsIn( found.data, listKey );

	const names = useMemo( () => {
		const map = new Map();

		byId( [ foundList, recordsIn( chosen.data, listKey ) ] ).forEach(
			( record, id ) => map.set( id, toName( record ) )
		);

		return map;
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ found.data, chosen.data ] );

	const byName = new Map(
		Array.from( names, ( [ id, name ] ) => [ name.toLowerCase(), id ] )
	);

	return h( FormTokenField, {
		__next40pxDefaultSize: true,
		__nextHasNoMarginBottom: true,
		label,
		value: value.map( ( id ) => names.get( id ) || `#${ id }` ),
		suggestions: foundList.map( toName ),
		onInputChange: settle,
		__experimentalValidateInput: ( token ) =>
			byName.has( token.toLowerCase() ),
		onChange: ( tokens ) => onChange( tokenIds( tokens, byName ) ),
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
 * @param {Function}             [props.toName]    A record's name (`record.name`, or `record.title`).
 * @param {string}               [props.listKey]   Where the records are in the route's answer ('' for the answer).
 * @return {Element} The chooser.
 */
export function RecordSelect( {
	value,
	onChange,
	route,
	label,
	noneLabel = 'None',
	toName = ( record ) => String( record.name ?? record.title ?? '' ),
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
