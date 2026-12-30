import {beforeEach, expect, it, vi} from 'vitest';
import {ref} from 'vue';
import {useSubmissionFilters} from './useSubmissionFilters.js';

const fetch = vi.fn();
const choices = {
	sections: [{id: 3, label: 'Botany'}],
	volumes: [{id: 8, label: 'Volume 1'}],
};
vi.mock('@/composables/useFetch', () => ({
	useFetch: () => ({data: ref({data: choices}), fetch}),
}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({t: (key) => key}),
}));
vi.mock('@/composables/useRouteFilters', () => ({
	useRouteFilters: () => ({
		getIds: (param) => (param === 'volumeIds' ? [8] : []),
	}),
}));
vi.mock('@/composables/useUrl', () => ({useUrl: () => ({apiUrl: ref('')})}));

const sectionIds = {choices: 'sections', labelKey: 'sections'};
const volumeIds = {choices: 'volumes', labelKey: 'volumes', isOptional: true};

beforeEach(() => fetch.mockClear());

it('offers a single choice only where some works have none', () => {
	const {filters, query} = useSubmissionFilters({sectionIds, volumeIds});

	expect(filters).toEqual([
		{
			param: 'volumeIds',
			heading: 'volumes',
			options: [{value: 8, label: 'Volume 1'}],
		},
	]);
	expect(query).toEqual({sectionIds: [], volumeIds: [8]});
});

it('asks for nothing without filters', () => {
	expect(useSubmissionFilters({}).filters).toEqual([]);
	expect(fetch).not.toHaveBeenCalled();
});
