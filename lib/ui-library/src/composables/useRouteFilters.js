import {useRoute, useRouter} from 'vue-router';

/**
 * What a list is limited to, kept in the address: `?filter=error&issueIds=2&issueIds=3`
 *
 * The search phrase and the page of a list are in useRouteList().
 */
export function useRouteFilters() {
	const route = useRoute();
	const router = useRouter();

	/** All values of a parameter as text; none if it is not in the address */
	function getValues(name) {
		return [route.query[name] ?? []].flat();
	}

	const getIds = (name) =>
		getValues(name)
			.map(Number)
			.filter((id) => id > 0);

	/**
	 * Goes to the first page of the list with other filters
	 *
	 * @param {Object} changes - Texts, or lists of them; without a value the filter goes
	 */
	function setFilters(changes) {
		return router.push({
			hash: route.hash,
			query: {...route.query, page: undefined, ...changes},
		});
	}

	return {getValues, getIds, setFilters};
}
