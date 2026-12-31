import {beforeEach, expect, test, vi} from 'vitest';
import {ref} from 'vue';
import {fetchAllContexts} from './fetchAllContexts.js';

let answer;
const asked = [];

vi.mock('./contextUrls.js', () => ({getContextApiUrl: () => 'contexts'}));
vi.mock('@/composables/useFetch', () => ({
	useFetch: (url, {query}) => {
		const data = ref(null);

		return {
			data,
			fetch: async () => {
				asked.push(query.page);
				data.value = await answer(query.page);
			},
		};
	},
}));

beforeEach(() => {
	asked.length = 0;
});

test('the pages after the first are asked for together and stay in their order', async () => {
	const waiting = [];
	answer = (page) =>
		page === 1
			? {data: ['a', 'b'], meta: {lastPage: 3}}
			: new Promise((resolve) => waiting.push(resolve));

	const all = fetchAllContexts();
	await vi.waitFor(() => expect(asked).toEqual([1, 2, 3]));
	waiting[1]({data: ['e'], meta: {lastPage: 3}});
	waiting[0]({data: ['c', 'd'], meta: {lastPage: 3}});

	expect(await all).toEqual(['a', 'b', 'c', 'd', 'e']);
});

test('one page is enough for a small site, and an empty one', async () => {
	answer = () => ({data: [], meta: {lastPage: 1}});

	expect(await fetchAllContexts()).toEqual([]);
	expect(asked).toEqual([1]);
});

test('a list with a part missing is not shown', async () => {
	answer = (page) => (page === 2 ? null : {data: ['a'], meta: {lastPage: 3}});

	expect(await fetchAllContexts()).toBeNull();
});
