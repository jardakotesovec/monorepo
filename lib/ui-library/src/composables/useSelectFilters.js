import {computed} from 'vue';
import {useRouteFilters} from './useRouteFilters';

/**
 * Selects that limit a list, kept in the address: `?status=active&typeIds=3`
 *
 * For FilterBar and the `query` of useFetchPaginated()
 *
 * @param {Function} getFilters - Returns `[{name, label, allLabel, options: [{value, label}], isList}]`.
 *   The names are parameters of the API; with `isList` it takes a list of values.
 */
export function useSelectFilters(getFilters) {
	const {getValues, setFilters} = useRouteFilters();

	const filters = computed(() =>
		getFilters().map((filter) => {
			const [chosen] = getValues(filter.name);
			return {
				...filter,
				value: filter.options.find(({value}) => String(value) === chosen)
					?.value,
			};
		}),
	);

	/** What is in the address, although the options may not be there yet */
	const filterQuery = computed(() =>
		Object.fromEntries(
			getFilters().flatMap(({name, isList}) => {
				const [chosen] = getValues(name);
				return chosen ? [[name, isList ? [chosen] : chosen]] : [];
			}),
		),
	);

	return {
		filters,
		filterQuery,
		isFiltered: computed(() => Object.keys(filterQuery.value).length > 0),
		setFilter: (name, value) => setFilters({[name]: value || undefined}),
	};
}
