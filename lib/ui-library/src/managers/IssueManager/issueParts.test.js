import {describe, expect, it} from 'vitest';
import {getShownParts, toFormProblem, toIssue} from './issueParts.js';

describe('issueParts', () => {
	it('ticks the usual parts of a new issue, and those that are shown of another', () => {
		expect(getShownParts()).toEqual(['volume', 'number', 'year']);
		expect(
			getShownParts({showVolume: true, showNumber: false, showYear: true}),
		).toEqual(['volume', 'year']);
	});

	it('turns the ticked parts into the properties of the API', () => {
		expect(toIssue({volume: 1, shownParts: ['volume', 'title']})).toEqual({
			volume: 1,
			showVolume: true,
			showNumber: false,
			showYear: false,
			showTitle: true,
		});
	});

	it('shows that nothing is ticked at the options', () => {
		expect(
			toFormProblem({errors: {showVolume: ['None.'], urlPath: ['Taken.']}}),
		).toEqual({errors: {shownParts: ['None.'], urlPath: ['Taken.']}});
		expect(toFormProblem(null)).toBe(null);
	});
});
