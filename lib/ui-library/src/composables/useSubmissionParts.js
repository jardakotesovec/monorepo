import {computed} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';

/**
 * A list that belongs to a submission or a version, such as contributors,
 * funders and galleys: loaded, ordered, and changed with forms in side panels.
 *
 * @param {string} path - Of the list in the API, below the journal
 * @param {string} orderName - Of the ids when the order is saved, e.g. "contributorIds"
 */
export function useSubmissionParts(path, orderName) {
	const {t} = useLocalize();
	const {notify} = useNotify();
	const {openForm} = useFormModal();
	const {confirmRequest} = useConfirmedRequest();
	const {triggerDataChange} = useDataChanged();

	const {data, isLoading, fetch: refresh} = useFetch(useUrl(path).apiUrl);
	refresh();

	const items = computed(() => data.value?.data ?? []);

	/** What was saved is in the list at once, so that nobody goes on with what was there before. */
	function keep(saved) {
		if (!saved?.id || !data.value) {
			return;
		}
		const isNew = !items.value.some(({id}) => id === saved.id);
		data.value = {
			...data.value,
			data: isNew
				? [...items.value, saved]
				: items.value.map((item) => (item.id === saved.id ? saved : item)),
		};
	}

	/** Also the page around knows about the list, e.g. by the names of the authors. */
	async function changed() {
		await refresh();
		triggerDataChange();
	}

	return {
		items,
		isLoading,
		refresh,
		changed,
		ordering: useSavedOrdering({
			items,
			apiUrl: useUrl(`${path}/order`).apiUrl,
			name: orderName,
			onSaved: changed,
		}),
		openPartForm: (options) =>
			openForm({
				...options,
				onSaved: (saved) => {
					keep(saved);
					return changed();
				},
			}),
		confirmDeletePart: ({id}, question) =>
			confirmRequest({
				...question,
				path: `${path}/${id}`,
				onDone: () => {
					notify(t('common.changesSaved'), 'success');
					return changed();
				},
			}),
	};
}
