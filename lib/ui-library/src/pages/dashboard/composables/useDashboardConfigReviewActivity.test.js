import {afterEach, expect, test, vi} from 'vitest';
import {getListedReviewMock} from '@/mockFactories/reviewAssignmentsMock';
import {
	remainingTime,
	useDashboardConfigReviewActivity,
} from './useDashboardConfigReviewActivity';

afterEach(() => vi.unstubAllGlobals());

test('remainingTime is the share of the time that is left', () => {
	const at = (day) => new Date(`2026-01-${day}T00:00:00Z`);

	expect(remainingTime(at('01'), at('11'), at('01'))).toBe(100);
	expect(remainingTime(at('01'), at('11'), at('06'))).toBe(50);
	expect(remainingTime(at('01'), at('11'), at('20'))).toBe(0);
	expect(remainingTime(at('01'), at('01'), at('01'))).toBe(0);
	expect(remainingTime(at('01'), null, at('05'))).toBe(0);
});

test('an overdue answer is a full ring in red', () => {
	vi.stubGlobal('pkp', {
		context: {timeZone: 'UTC', currentLocale: 'en', dateFormatShort: 'Y-m-d'},
		localeKeys: {},
	});
	const {getReviewIndicatorProps} = useDashboardConfigReviewActivity();

	expect(
		getReviewIndicatorProps({
			reviewAssignment: getListedReviewMock('responseOverdue'),
		}),
	).toMatchObject({
		colorVariant: 'attention',
		displayVariant: 'progress',
		progress: 100,
	});
});
