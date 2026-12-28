import {useFetch} from '@/composables/useFetch';
import {getJournalApiUrl} from './journalUrls.js';

/** As many as the API gives at once */
const PER_PAGE = 100;

/**
 * All journals of the site in their order, also those that are not public
 *
 * @returns {Promise<Array|null>} null if they could not be loaded, which useFetch() has shown then
 */
export async function fetchAllJournals() {
	const journals = [];
	let lastPage = 1;

	for (let page = 1; page <= lastPage; page++) {
		const {data, fetch} = useFetch(getJournalApiUrl(), {
			query: {page, perPage: PER_PAGE},
		});
		await fetch();
		if (!data.value) {
			return null;
		}
		journals.push(...data.value.data);
		lastPage = data.value.meta.lastPage;
	}

	return journals;
}
