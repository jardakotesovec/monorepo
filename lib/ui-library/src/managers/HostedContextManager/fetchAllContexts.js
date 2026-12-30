import {useFetch} from '@/composables/useFetch';
import {getContextApiUrl} from './contextUrls.js';

/** As many as the API gives at once */
const PER_PAGE = 100;

/**
 * All contexts of the site in their order, also those that are not public
 *
 * @returns {Promise<Array|null>} null if they could not be loaded, which useFetch() has shown then
 */
export async function fetchAllContexts() {
	const contexts = [];
	let lastPage = 1;

	for (let page = 1; page <= lastPage; page++) {
		const {data, fetch} = useFetch(getContextApiUrl(), {
			query: {page, perPage: PER_PAGE},
		});
		await fetch();
		if (!data.value) {
			return null;
		}
		contexts.push(...data.value.data);
		lastPage = data.value.meta.lastPage;
	}

	return contexts;
}
