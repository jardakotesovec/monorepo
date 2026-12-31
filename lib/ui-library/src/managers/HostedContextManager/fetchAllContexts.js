import {useFetch} from '@/composables/useFetch';
import {getContextApiUrl} from './contextUrls.js';

/** As many as the API gives at once */
const PER_PAGE = 100;

/**
 * All contexts of the site in their order, also those that are not public
 *
 * The first page says how many there are, the others are asked for at the same time.
 *
 * @returns {Promise<Array|null>} null if they could not be loaded, which useFetch() has shown then
 */
export async function fetchAllContexts() {
	const first = await fetchPage(1);
	if (!first) {
		return null;
	}

	const others = await Promise.all(
		Array.from({length: first.meta.lastPage - 1}, (_, index) =>
			fetchPage(index + 2),
		),
	);

	return others.every(Boolean)
		? [first, ...others].flatMap(({data}) => data)
		: null;
}

async function fetchPage(page) {
	const {data, fetch} = useFetch(getContextApiUrl(), {
		query: {page, perPage: PER_PAGE},
	});
	await fetch();

	return data.value;
}
