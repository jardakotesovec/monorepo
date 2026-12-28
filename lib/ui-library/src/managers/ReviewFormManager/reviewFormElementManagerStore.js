import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {buildReviewFormElementForm} from './reviewFormElementForm.js';
import {useReviewFormElementManagerConfig} from './useReviewFormElementManagerConfig.js';

/** The questions of one review form */
export const useReviewFormElementManagerStore = defineComponentStore(
	'reviewFormElementManager',
	({reviewFormId}) => {
		const path = `reviewForms/${reviewFormId}/elements`;
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useReviewFormElementManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchElements,
		} = useFetch(useUrl(path).apiUrl);
		fetchElements();

		const elements = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		const ordering = useSavedOrdering({
			items: elements,
			apiUrl: useUrl(`${path}/order`).apiUrl,
			name: 'elementIds',
			onSaved: fetchElements,
		});

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchElements();
		}

		function openReviewFormElementForm(title, element) {
			openForm({
				id: 'reviewFormElement',
				title,
				build: (form) =>
					buildReviewFormElementForm(form, {reviewFormId, element}),
				onSaved: fetchElements,
			});
		}

		function elementAdd() {
			openReviewFormElementForm(t('manager.reviewFormElements.create'));
		}

		function elementEdit(element) {
			openReviewFormElementForm(t('manager.reviewFormElements.edit'), element);
		}

		function elementDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('common.confirmDelete'),
				path: `${path}/${id}`,
				onDone: changed,
			});
		}

		return {
			elements,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (element) => fns.getItemActions(element),
			getQuestion: (element) => fns.getQuestion(element),
			elementAdd,
			elementEdit,
			elementDelete,
		};
	},
);
