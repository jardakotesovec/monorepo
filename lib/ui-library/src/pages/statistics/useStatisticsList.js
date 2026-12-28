import {computed, watch} from 'vue';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {useRouteList} from '@/composables/useRouteList';
import {useUrl} from '@/composables/useUrl';

/**
 * A table of what was opened, the most often first. Search, page and order are
 * in the address.
 *
 * @param {string} path - In the API
 * @param {Object} limits - A ref with the days and filters for the API
 */
export function useStatisticsList(path, limits) {
	const {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage} =
		useRouteList();
	const {getValues, setFilters} = useRouteFilters();

	const isLeastFirst = computed(() => getValues('sort')[0] === 'views');
	/** What the table, the chart above it and the files to download have in common */
	const timelineQuery = computed(() => ({...limits.value, ...query.value}));
	const listQuery = computed(() => ({
		...timelineQuery.value,
		...(isLeastFirst.value && {sort: 'views'}),
	}));

	const {data, items, pagination, isLoading, fetch} = useFetchPaginated(
		useUrl(path).apiUrl,
		{query: listQuery, currentPage, setCurrentPage, pageSize: 30},
	);
	watch([() => JSON.stringify(listQuery.value), currentPage], () => fetch(), {
		immediate: true,
	});

	return {
		items,
		meta: computed(() => data.value?.meta ?? {}),
		pagination,
		isLoading,
		listQuery,
		timelineQuery,
		searchPhrase,
		setSearchPhrase,
		setCurrentPage,
		sortDescriptor: computed(() => ({
			column: 'views',
			direction: isLeastFirst.value ? 'ascending' : 'descending',
		})),
		turnOrder: () =>
			setFilters({sort: isLeastFirst.value ? undefined : 'views'}),
	};
}
