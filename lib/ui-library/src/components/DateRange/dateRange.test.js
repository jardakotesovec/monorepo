import {describe, expect, it} from 'vitest';
import {findDateRangeProblem} from './dateRange.js';

const limits = {min: '2001-01-01', max: '2026-12-22'};
const find = (startDate, endDate) =>
	findDateRangeProblem({startDate, endDate}, limits);

describe('findDateRangeProblem', () => {
	it('accepts a range, a single day and open ends', () => {
		expect(find('2026-01-01', '2026-01-31')).toBe(null);
		expect(find('2026-01-01', '2026-01-01')).toBe(null);
		expect(find('2026-01-01', '')).toBe(null);
		expect(find('', '2026-01-01')).toBe(null);
		expect(find('', '')).toBe(null);
	});

	it('tells what is wrong', () => {
		expect(find('1.1.2026', '')).toBe('format');
		expect(find('2026-02-30', '')).toBe('missing');
		expect(find('2026-13-01', '')).toBe('missing');
		expect(find('2026-02-02', '2026-02-01')).toBe('order');
		expect(find('2000-12-31', '')).toBe('tooEarly');
		expect(find('', '2026-12-23')).toBe('tooLate');
		expect(find('2027-01-01', '')).toBe('tooLate');
	});
});
