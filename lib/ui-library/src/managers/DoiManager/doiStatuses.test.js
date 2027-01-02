import {expect, test, vi} from 'vitest';
import {getDoiFilters} from './doiStatuses.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));

const filtersIn = (stages, of = 'submissions') => {
	vi.stubGlobal('pkp', {site: {stages}});
	return getDoiFilters(of).flatMap(({filters}) =>
		filters.map(({value}) => value),
	);
};

test('only an application with reviews asks what is not accepted yet', () => {
	const journal = [
		{stage: 'review', isReview: true},
		{stage: 'production', isReview: false},
	];
	const server = [{stage: 'production', isReview: false}];

	expect(filtersIn(journal).slice(-3)).toEqual([
		'published',
		'unpublished',
		'notAccepted',
	]);
	expect(filtersIn(server).slice(-2)).toEqual(['published', 'unpublished']);
	expect(filtersIn(server)).not.toContain('notAccepted');
	expect(filtersIn(journal, 'issues').at(-1)).toBe('stale');
});
