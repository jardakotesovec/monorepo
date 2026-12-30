import {expect, test, vi} from 'vitest';
import {getDoiFilters} from './doiStatuses.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));

const filtersIn = (stages, of = 'submissions') => {
	vi.stubGlobal('pkp', {site: {stages}});
	return getDoiFilters(of).flatMap(({filters}) =>
		filters.map(({value}) => value),
	);
};

test('a preprint server asks what is online, not what is accepted', () => {
	const journal = [
		{stage: 'review', isReview: true},
		{stage: 'production', isReview: false},
	];
	const server = [{stage: 'production', isReview: false}];

	expect(filtersIn(journal)).toContain('notAccepted');
	expect(filtersIn(journal)).not.toContain('unpublished');
	expect(filtersIn(server).slice(-2)).toEqual(['published', 'unpublished']);
	expect(filtersIn(server)).not.toContain('notAccepted');
	expect(filtersIn(journal, 'issues').at(-1)).toBe('stale');
});
