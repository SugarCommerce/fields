/**
 * A sortable of rows in a real browser: dragged by its handle -- the row
 * lifted and following the pointer while a gap marks where it lands, a
 * finger's drag as well as a mouse's -- the order posted is the order the
 * rows stand in, the move is said aloud, and the switches keep one on.
 *
 * Run:
 *   npm run test:browser
 *
 * Environment:
 *   PHP_BINARY   The PHP that draws the field (default `php`).
 *   PW_CHANNEL   The browser channel (default `chrome`).
 */
import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const pkg = resolve( dirname( fileURLToPath( import.meta.url ) ), '../..' );
const { html } = JSON.parse(
	execFileSync( process.env.PHP_BINARY ?? 'php', [
		join( pkg, 'tests/browser/sortable-rows.php' ),
	] ).toString()
);

// The kit's build wants WordPress's dom-ready and api-fetch, and its
// configuration under its handle.
const page = `<!doctype html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>${ readFileSync( join( pkg, 'assets/css/field-kit.css' ), 'utf8' ) }
.screen-reader-text{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
body{margin:24px;font:14px sans-serif}</style>
<script>window.wp={domReady:(f)=>document.readyState==='loading'?document.addEventListener('DOMContentLoaded',f):f(),apiFetch:()=>Promise.resolve({})};
window.SugarCommerceFields={'sugarcommerce-fields':{restUrl:'/',restNonce:'n',i18n:{},icons:{}}};</script>
</head><body class="wp-core-ui" data-field-kit-build="sugarcommerce-fields"><form id="form">${ html }</form>
<script id="sugarcommerce-fields-js">${ readFileSync(
	join( pkg, 'assets/build/field-kit.js' ),
	'utf8'
).replace( /<\/script/g, '<\\/script' ) }</script></body></html>`;

/**
 * The rows' keys, and which are on, in the order they stand.
 *
 * @param {import('@playwright/test').Page} browser The page.
 * @return {Promise<string[]>} `key+` or `key-` for each.
 */
const rows = ( browser ) =>
	browser.$$eval( '.field-kit__sortable-row', ( items ) =>
		items.map(
			( item ) =>
				item.dataset.key +
				( item.querySelector( 'input[type="checkbox"]' ).checked
					? '+'
					: '-' )
		)
	);

/**
 * What the form would send for the order.
 *
 * @param {import('@playwright/test').Page} browser The page.
 * @return {Promise<string[]>} The keys.
 */
const posted = ( browser ) =>
	browser.$eval( '#form', ( form ) =>
		new FormData( form ).getAll( 'shop[gateways][order][]' )
	);

/**
 * Drag a row's handle with the mouse to below another row's middle.
 *
 * @param {import('@playwright/test').Page} browser  The page.
 * @param {string}                          from     The row dragged.
 * @param {string}                          to       The row it goes below.
 * @param {Function}                        [during] Called while it is held.
 */
async function drag( browser, from, to, during ) {
	const handle = await browser
		.locator( `[data-key="${ from }"] .field-kit__drag-handle` )
		.boundingBox();
	const target = await browser
		.locator( `[data-key="${ to }"]` )
		.boundingBox();
	const x = handle.x + handle.width / 2;

	await browser.mouse.move( x, handle.y + handle.height / 2 );
	await browser.mouse.down();

	for (
		let y = handle.y + handle.height / 2;
		y <= target.y + target.height * 0.75;
		y += 6
	) {
		await browser.mouse.move( x, y );
	}

	if ( during ) {
		await during();
	}

	await browser.mouse.up();
}

for ( const width of [ 1280, 390 ] ) {
	test( `at ${ width }: a row dragged by its handle lands where its gap was`, async ( {
		page: browser,
	} ) => {
		const errors = [];

		browser.on( 'pageerror', ( error ) => errors.push( error.message ) );
		await browser.setViewportSize( { width, height: 800 } );
		await browser.setContent( page );

		expect( await rows( browser ) ).toEqual( [
			'stripe+',
			'paypal+',
			'bank-',
		] );
		await expect(
			browser.locator( '[data-key="stripe"] [data-sortable-lead]' )
		).toBeVisible();

		await drag( browser, 'stripe', 'paypal', async () => {
			// Lifted, above the others, with a gap as tall as it is.
			await expect(
				browser.locator( '.field-kit__sortable-row.is-dragging' )
			).toHaveCSS( 'position', 'fixed' );
			await expect(
				browser.locator( '.field-kit__sortable-gap' )
			).toHaveCount( 1 );
		} );

		expect( await rows( browser ) ).toEqual( [
			'paypal+',
			'stripe+',
			'bank-',
		] );
		expect( await posted( browser ) ).toEqual( [
			'paypal',
			'stripe',
			'bank',
		] );
		await expect(
			browser.locator( '.field-kit__sortable-gap' )
		).toHaveCount( 0 );
		await expect(
			browser.locator( '.field-kit__sortable-status' )
		).toHaveText( 'Stripe moved to 2 of 3.' );
		await expect(
			browser.locator( '[data-key="paypal"] [data-sortable-lead]' )
		).toBeVisible();
		await expect(
			browser.locator( '[data-key="stripe"] [data-sortable-lead]' )
		).toBeHidden();

		// A drag that ends where it began is no move.
		await drag( browser, 'bank', 'bank' );
		expect( await posted( browser ) ).toEqual( [
			'paypal',
			'stripe',
			'bank',
		] );

		expect( errors ).toEqual( [] );
	} );
}

test( 'a finger drags a row too, and one switch always stays on', async ( {
	browser,
} ) => {
	const context = await browser.newContext( {
		hasTouch: true,
		isMobile: true,
		viewport: { width: 390, height: 800 },
	} );
	const touch = await context.newPage();

	await touch.setContent( page );

	const handle = await touch
		.locator( '[data-key="bank"] .field-kit__drag-handle' )
		.boundingBox();
	const top = await touch.locator( '[data-key="stripe"]' ).boundingBox();
	const client = await context.newCDPSession( touch );
	const point = ( y ) => [ { x: handle.x + handle.width / 2, y, id: 1 } ];

	await client.send( 'Input.dispatchTouchEvent', {
		type: 'touchStart',
		touchPoints: point( handle.y + handle.height / 2 ),
	} );

	for ( let y = handle.y + handle.height / 2; y >= top.y + 4; y -= 8 ) {
		await client.send( 'Input.dispatchTouchEvent', {
			type: 'touchMove',
			touchPoints: point( y ),
		} );
	}

	await client.send( 'Input.dispatchTouchEvent', {
		type: 'touchEnd',
		touchPoints: [],
	} );

	expect( await rows( touch ) ).toEqual( [ 'bank-', 'stripe+', 'paypal+' ] );

	// The bank is off, so Stripe leads; switch both others off and the
	// last one stays on.
	await touch
		.locator( '[data-key="stripe"] input[type="checkbox"]' )
		.setChecked( false, { force: true } );
	await touch
		.locator( '[data-key="paypal"] input[type="checkbox"]' )
		.setChecked( false, { force: true } )
		.catch( () => {} );

	expect( await rows( touch ) ).toEqual( [ 'bank-', 'stripe-', 'paypal+' ] );
	await expect( touch.locator( '.field-kit__sortable-status' ) ).toHaveText(
		'At least one stays on.'
	);

	await context.close();
} );
