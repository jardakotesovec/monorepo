import {describe, expect, test} from 'vitest';
import {
	getCandidateFilters,
	getDaysSince,
	toCandidateQuery,
} from './reviewerCandidateFilters';

const filters = getCandidateFilters((key) => key);

describe('toCandidateQuery', () => {
	test('asks for nothing if no filter is on', () => {
		expect(toCandidateQuery(filters, {})).toEqual({});
	});

	test('has the values of the filters that are on', () => {
		expect(toCandidateQuery(filters, {completed: 0, active: [1, 4]})).toEqual({
			completedFrom: 0,
			activeFrom: 1,
			activeTo: 4,
		});
	});
});

describe('getDaysSince', () => {
	const now = new Date(2026, 2, 10, 12).getTime();

	test('counts the days of the calendar', () => {
		expect(getDaysSince(new Date(2026, 2, 10, 0, 5), now)).toBe(0);
		expect(getDaysSince(new Date(2026, 2, 9, 23, 55), now)).toBe(1);
		expect(getDaysSince(new Date(2026, 2, 8, 13), now)).toBe(2);
	});

	test('is never negative, and null without a date', () => {
		expect(getDaysSince(new Date(2026, 2, 11), now)).toBe(0);
		expect(getDaysSince(null, now)).toBeNull();
	});
});
