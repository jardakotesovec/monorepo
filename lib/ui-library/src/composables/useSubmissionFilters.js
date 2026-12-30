import {computed, reactive, ref} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {useUrl} from '@/composables/useUrl';

/**
 * Sections and what else a list of works can be limited to. The chosen ones are
 * in the address: `?sectionIds=1&sectionIds=2`
 *
 * @param {Object} known - The filters by their names, such as `app.statisticsFilters`
 */
export function useSubmissionFilters(known) {
	const params = Object.keys(known);
	const {t} = useLocalize();
	const {getIds} = useRouteFilters();
	const {data, fetch} = useFetch(useUrl('submissionFilters').apiUrl);
	if (params.length) {
		fetch();
	}

	/** Those between which there is something to choose */
	const filters = computed(() =>
		params
			.map((param) => ({
				param,
				heading: t(known[param].labelKey),
				options: (data.value?.data[known[param].choices] ?? []).map(
					({id, label}) => ({
						value: id,
						label,
					}),
				),
			}))
			.filter(
				({param, options}) =>
					options.length > (known[param].isOptional ? 0 : 1),
			),
	);
	/** For the API */
	const query = computed(() =>
		Object.fromEntries(params.map((param) => [param, getIds(param)])),
	);
	/** For people: what is chosen, `{label, value}` */
	const descriptions = computed(() =>
		filters.value.map(({param, heading, options}) => {
			const chosen = options.filter(({value}) => getIds(param).includes(value));
			return {
				label: heading,
				value: chosen.length
					? chosen.map(({label}) => label).join(t('common.commaListSeparator'))
					: t('stats.downloadReport.allFilters', {filter: heading}),
			};
		}),
	);
	const isOpen = ref(params.some((param) => getIds(param).length));

	return reactive({
		filters,
		query,
		descriptions,
		isOpen,
		toggle: () => (isOpen.value = !isOpen.value),
	});
}
