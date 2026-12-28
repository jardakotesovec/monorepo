import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml, stripHtml} from '@/utils/html';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {buildHighlightForm} from './highlightForm.js';
import {useHighlightManagerConfig} from './useHighlightManagerConfig.js';

/** What the homepage points out to readers. */
export const useHighlightManagerStore = defineComponentStore(
	'highlightManager',
	() => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useHighlightManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchHighlights,
		} = useFetch(useUrl('highlights').apiUrl);
		fetchHighlights();

		const highlights = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		const ordering = useSavedOrdering({
			items: highlights,
			apiUrl: useUrl('highlights/order').apiUrl,
			name: 'highlightIds',
			onSaved: fetchHighlights,
		});

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchHighlights();
		}

		function openHighlightForm(title, highlight) {
			openForm({
				id: 'highlight',
				title,
				build: (form) => buildHighlightForm(form, highlight),
				onSaved: fetchHighlights,
			});
		}

		function highlightAdd() {
			openHighlightForm(t('manager.highlights.add'));
		}

		function highlightEdit(highlight) {
			openHighlightForm(t('manager.highlights.edit'), highlight);
		}

		function highlightDelete({id, title}) {
			confirmRequest({
				title: t('manager.highlights.delete'),
				message: t('manager.highlights.confirmDelete', {
					title: escapeHtml(stripHtml(localize(title))),
				}),
				path: `highlights/${id}`,
				onDone: changed,
			});
		}

		return {
			highlights,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (highlight) => fns.getItemActions(highlight),
			highlightAdd,
			highlightEdit,
			highlightDelete,
		};
	},
);
