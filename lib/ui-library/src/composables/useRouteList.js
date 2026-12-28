import {computed} from 'vue';
import {useRoute, useRouter} from 'vue-router';

/**
 * The search phrase and the page of a list, kept in the address: `?search=climate&page=2`
 *
 * For `<Search>`, `useFetchPaginated()` and the pagination of a table.
 */
export function useRouteList() {
	const route = useRoute();
	const router = useRouter();

	const searchPhrase = computed(() => route.query.search ?? '');
	const currentPage = computed(() => Number(route.query.page) || 1);
	/** For the API */
	const query = computed(() =>
		searchPhrase.value ? {search: searchPhrase.value} : {},
	);

	function setSearchPhrase(search) {
		return go({search: search || undefined, page: undefined});
	}

	function setCurrentPage(page) {
		return go({page: page > 1 ? page : undefined});
	}

	function go(changes) {
		return router.push({
			hash: route.hash,
			query: {...route.query, ...changes},
		});
	}

	return {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage};
}
