import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/** One answer of the API, for what a form offers to choose from. Null if there was none. */
export async function loadData(path, query) {
	const {data, fetch} = useFetch(useUrl(path).apiUrl, {query});
	await fetch();
	return data.value?.data ?? null;
}

/**
 * All pages of a list, for what has to be seen or chosen as a whole, such as an order.
 * Null if something went wrong.
 */
export async function loadAll(path, query) {
	const items = [];
	let page = 1;
	let lastPage = 1;

	while (page <= lastPage) {
		const {data, fetch} = useFetch(useUrl(path).apiUrl, {
			query: {...query, page, perPage: 100},
		});
		await fetch();
		if (!data.value) {
			return null;
		}
		items.push(...data.value.data);
		lastPage = data.value.meta?.lastPage ?? 1;
		page++;
	}

	return items;
}
