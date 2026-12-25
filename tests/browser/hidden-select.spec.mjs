/**
 * The select under a picker, in a list's row.
 *
 * The script hides the real select with core's `screen-reader-text`, which is
 * one pixel and out of the flow. A row's controls are told to fill it, and the
 * hidden one filled the window instead: a sideways scrollbar on every screen
 * with a country picker in a list.
 */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { expect, test } from '@playwright/test';

const css = readFileSync(
	fileURLToPath(
		new URL( '../../assets/css/field-kit.css', import.meta.url )
	),
	'utf8'
);

// Core's own rule, as wp-admin/css/common.css has it.
const core =
	'.screen-reader-text{border:0;clip-path:inset(50%);height:1px;margin:-1px;overflow:hidden;padding:0;position:absolute;width:1px;word-wrap:normal!important}';

const select =
	'<select class="field-kit__select field-kit__select--enhanced screen-reader-text"><option>France</option></select>';

const rows = {
	stacked: `<div class="field-kit__repeater-fields"><div class="field-kit__field">${ select }</div></div>`,
	card: `<div class="field-kit__settings-card-fields"><div class="field-kit__repeater-fields"><div class="field-kit__field">${ select }</div></div></div>`,
	table: `<table class="field-kit__repeater-table"><tbody><tr><td><div class="field-kit__field">${ select }</div></td></tr></tbody></table>`,
};

for ( const [ name, row ] of Object.entries( rows ) ) {
	test( `stays a pixel wide in a ${ name } row`, async ( { page } ) => {
		await page.setViewportSize( { width: 900, height: 600 } );
		await page.setContent(
			`<style>${ core }${ css }</style><div style="margin-inline-start:300px">${ row }</div>`
		);

		const box = await page.locator( 'select' ).boundingBox();
		const wide = await page.evaluate(
			() => document.documentElement.scrollWidth
		);

		expect( box.width ).toBeLessThanOrEqual( 1 );
		expect( wide ).toBe( 900 );
	} );
}
