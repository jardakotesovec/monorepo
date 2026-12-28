import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import ReviewFormModal from './ReviewFormModal.vue';
import {buildReviewFormForm} from './reviewFormForm.js';
import {useReviewFormManagerConfig} from './useReviewFormManagerConfig.js';

export const useReviewFormManagerStore = defineComponentStore(
	'reviewFormManager',
	() => {
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useReviewFormManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchReviewForms,
		} = useFetch(useUrl('reviewForms').apiUrl);
		fetchReviewForms();

		const reviewForms = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		const ordering = useSavedOrdering({
			items: reviewForms,
			apiUrl: useUrl('reviewForms/order').apiUrl,
			name: 'reviewFormIds',
			onSaved: fetchReviewForms,
		});

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchReviewForms();
		}

		function reviewFormAdd() {
			openForm({
				id: 'reviewForm',
				title: t('manager.reviewForms.create'),
				build: (form) => buildReviewFormForm(form),
				// Its questions are next.
				onSaved: async (reviewForm) => {
					await fetchReviewForms();
					openReviewForm(reviewForm, 'elements');
				},
			});
		}

		function openReviewForm(reviewForm, tab) {
			openSideModal(ReviewFormModal, {
				reviewForm,
				tab,
				onSaved: changed,
			});
		}

		function reviewFormEdit(reviewForm) {
			openReviewForm(reviewForm, 'reviewForm');
		}

		function reviewFormPreview(reviewForm) {
			openReviewForm(reviewForm, 'preview');
		}

		/** Whether editors can choose it for new reviews. */
		function reviewFormToggle({id, isActive}) {
			confirmRequest({
				title: isActive
					? t('grid.action.deactivate')
					: t('grid.action.activate'),
				message: isActive
					? t('manager.reviewForms.confirmDeactivate')
					: t('manager.reviewForms.confirmActivate'),
				path: `reviewForms/${id}`,
				method: 'PATCH',
				body: {isActive: !isActive},
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function reviewFormCopy({id}) {
			confirmRequest({
				title: t('grid.action.copy'),
				message: t('manager.reviewForms.confirmCopy'),
				path: `reviewForms/${id}/copies`,
				method: 'POST',
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function reviewFormDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('manager.reviewForms.confirmDelete'),
				path: `reviewForms/${id}`,
				onDone: changed,
			});
		}

		return {
			reviewForms,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (reviewForm) => fns.getItemActions(reviewForm),
			reviewFormAdd,
			reviewFormEdit,
			reviewFormPreview,
			reviewFormToggle,
			reviewFormCopy,
			reviewFormDelete,
		};
	},
);
