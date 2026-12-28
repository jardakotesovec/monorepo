import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import {buildReviewerRecommendationForm} from './reviewerRecommendationForm.js';
import {useReviewerRecommendationManagerConfig} from './useReviewerRecommendationManagerConfig.js';

export const useReviewerRecommendationManagerStore = defineComponentStore(
	'reviewerRecommendationManager',
	() => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useReviewerRecommendationManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchRecommendations,
		} = useFetch(useUrl('reviewerRecommendations').apiUrl);
		fetchRecommendations();

		const recommendations = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchRecommendations();
		}

		function openReviewerRecommendationForm(title, recommendation) {
			openForm({
				id: 'reviewerRecommendation',
				title,
				build: (form) => buildReviewerRecommendationForm(form, recommendation),
				onSaved: fetchRecommendations,
			});
		}

		function recommendationAdd() {
			openReviewerRecommendationForm(
				t('grid.action.addReviewerRecommendation'),
			);
		}

		function recommendationEdit(recommendation) {
			openReviewerRecommendationForm(
				t('grid.action.editReviewerRecommendation'),
				recommendation,
			);
		}

		/** Whether reviewers can choose it. */
		function recommendationToggle({id, isActive, ...recommendation}) {
			const title = escapeHtml(localize(recommendation.title));

			confirmRequest({
				title: isActive
					? t('manager.reviewerRecommendations.deactivate.title')
					: t('manager.reviewerRecommendations.activate.title'),
				message: isActive
					? t('manager.reviewerRecommendations.confirmDeactivate', {title})
					: t('manager.reviewerRecommendations.confirmActivate', {title}),
				path: `reviewerRecommendations/${id}`,
				method: 'PATCH',
				body: {isActive: !isActive},
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function recommendationDelete({id, title}) {
			confirmRequest({
				title: t('grid.action.deleteReviewerRecommendation'),
				message: t('manager.reviewerRecommendations.confirmDelete', {
					title: escapeHtml(localize(title)),
				}),
				path: `reviewerRecommendations/${id}`,
				onDone: changed,
			});
		}

		return {
			recommendations,
			columns,
			isLoading,
			extender,
			getItemActions: (recommendation) => fns.getItemActions(recommendation),
			recommendationAdd,
			recommendationEdit,
			recommendationToggle,
			recommendationDelete,
		};
	},
);
