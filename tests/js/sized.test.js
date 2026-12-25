/**
 * A closed row that says a number and its unit.
 */
import { describe, expect, it } from 'vitest';

import Repeater from '../../assets/js/fields/structure/repeater';

/**
 * What a closed lesson says of when it opens.
 *
 * @param {string} value The number typed.
 * @param {string} unit  The unit chosen.
 * @return {string} The text.
 */
function said( value, unit ) {
	const row = document.createElement( 'li' );

	row.className = 'field-kit__repeater-row';
	row.innerHTML = `
		<div data-field-key="opens">
			<span class="field-kit__dimension">
				<input type="number" class="field-kit__dimension-value" value="${ value }">
				<select class="field-kit__dimension-unit">
					<option value="day" data-one="day"${
						unit === 'day' ? ' selected' : ''
					}>Days</option>
					<option value="week" data-one="week"${
						unit === 'week' ? ' selected' : ''
					}>Weeks</option>
				</select>
			</span>
		</div>`;

	return Repeater.summaryOf( row, [
		{
			text: [ 'opens after {opens|lower}' ],
			when: [ { field: 'opens', operator: '>', value: 0 } ],
		},
	] );
}

describe( 'a length of time in a closed row', () => {
	it( 'says the number and its unit', () => {
		expect( said( '2', 'week' ) ).toBe( 'opens after 2 weeks' );
		expect( said( '1', 'week' ) ).toBe( 'opens after 1 week' );
	} );

	it( 'says nothing for none', () => {
		expect( said( '0', 'day' ) ).toBe( '' );
		expect( said( '', 'week' ) ).toBe( '' );
	} );
} );
