import {expect, test, vi} from 'vitest';
import {useManageEmailsConfig} from './useManageEmailsConfig.js';

vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({t: (key) => key, tk: (key) => key}),
}));

const forEverybody = {
	groups: ['submission', 'review', 'copyediting', 'production'],
	sentBy: [],
	sentTo: ['author', 'reviewer', 'assistant', 'subscriptionManager'],
};

const filtersIn = (stages) => {
	vi.stubGlobal('pkp', {site: {stages}});
	return useManageEmailsConfig()
		.getFilters({emails: [forEverybody]})
		.map(({options}) => options.map(({value}) => value));
};

test('emails are filtered by what the application has', () => {
	expect(
		filtersIn([
			{stage: 'submission'},
			{stage: 'review', isReview: true},
			{stage: 'copyediting'},
			{stage: 'production'},
		]),
	).toEqual([
		['submission', 'review', 'copyediting', 'production'],
		['system'],
		['reviewer', 'assistant', 'author'],
	]);
	expect(filtersIn([{stage: 'production'}])).toEqual([
		['submission', 'production'],
		['system'],
		['author'],
	]);
});
