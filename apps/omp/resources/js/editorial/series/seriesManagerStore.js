import {computed} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildSeriesForm} from './seriesForm.js';
import {useSeriesManagerConfig} from './useSeriesManagerConfig.js';

/** The series of a press. In the API they are `sections`, as in the core. */
export const useSeriesManagerStore = defineComponentStore(
	'seriesManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useSeriesManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchSeries,
		} = useFetch(useUrl('sections').apiUrl);
		const {data: categoryData, fetch: fetchCategories} = useFetch(
			useUrl('categories').apiUrl,
		);
		fetchSeries();
		fetchCategories();

		const series = computed(() => data.value?.data ?? []);
		const categories = computed(() => categoryData.value?.data ?? []);
		const columns = computed(() =>
			fns.getColumns({categories: categories.value}),
		);

		const ordering = useSavedOrdering({
			items: series,
			apiUrl: useUrl('sections/order').apiUrl,
			name: 'sectionIds',
			onSaved: fetchSeries,
		});

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchSeries();
		}

		function openSeriesForm(title, series) {
			openForm({
				id: 'series',
				title,
				context: {series},
				build: (form) => buildSeriesForm(form, {series}),
				onSaved: fetchSeries,
			});
		}

		/** Whether authors can submit to it. */
		function seriesToggle({id, isInactive}) {
			confirmRequest({
				title: isInactive
					? t('grid.action.activate')
					: t('grid.action.deactivate'),
				message: isInactive
					? t('manager.sections.confirmActivateSection')
					: t('manager.sections.confirmDeactivateSection'),
				path: `sections/${id}`,
				method: 'PATCH',
				body: {isInactive: !isInactive},
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		return {
			series,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (series) => fns.getItemActions(series),
			seriesAdd: () => openSeriesForm(t('manager.series.create')),
			seriesEdit: (series) => openSeriesForm(t('common.edit'), series),
			seriesToggle,
			seriesDelete: ({id}) =>
				confirmRequest({
					title: t('common.delete'),
					message: t('manager.series.confirmDelete'),
					path: `sections/${id}`,
					onDone: changed,
				}),
		};
	},
);
