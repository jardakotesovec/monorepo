import {describe, expect, it, vi} from 'vitest';
import {
	getEditorialRanges,
	getIntervals,
	getTimelineLabel,
	getUsageRanges,
} from './statisticsPeriod.js';

const TODAY = '2026-03-10';
const days = ({startDate, endDate}) => [startDate, endDate];

describe('statisticsPeriod', () => {
	it('ends yesterday for usage', () => {
		const ranges = getUsageRanges(TODAY);
		expect(days(ranges[0])).toEqual(['2026-02-08', '2026-03-09']);
		expect(days(ranges[1])).toEqual(['2025-12-10', '2026-03-09']);
		expect(days(ranges[2])).toEqual(['2025-03-10', '2026-03-09']);
		expect(days(ranges[3])).toEqual(['', '']);
	});

	it('ends today for the work of the editors', () => {
		const ranges = getEditorialRanges(TODAY);
		expect(days(ranges[0])).toEqual(['2025-12-11', '2026-03-10']);
		expect(days(ranges[1])).toEqual(['2026-01-01', '2026-03-10']);
		expect(days(ranges[2])).toEqual(['2025-01-01', '2025-12-31']);
		expect(days(ranges[3])).toEqual(['2024-01-01', '2025-12-31']);
	});

	it('shows days of short ranges and months of long ones', () => {
		const intervals = (startDate, endDate = '') =>
			getIntervals({startDate, endDate}, TODAY);

		expect(intervals('2026-02-08')).toEqual(['day']);
		expect(intervals('2025-12-10', '2026-03-09')).toEqual(['day', 'month']);
		expect(intervals('2025-03-10', '2026-03-09')).toEqual(['month']);
		expect(intervals('')).toEqual(['month']);
	});

	it('names days as the journal writes them, and months', () => {
		vi.stubGlobal('pkp', {
			context: {currentLocale: 'en', dateFormatLong: 'j F Y', timeZone: 'UTC'},
		});
		expect(getTimelineLabel('2026-12-31')).toBe('31 December 2026');
		expect(getTimelineLabel('2026-12')).toBe('December 2026');
		vi.unstubAllGlobals();
	});
});
