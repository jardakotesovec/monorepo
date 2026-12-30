import {useRoute, useRouter} from 'vue-router';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import WorkflowRevisionModal from '../modals/WorkflowRevisionModal.vue';
import {needsMoreReviews} from './useWorkflowStatus';

/** Compared with `like` of a decision. They end or leave the round, so there should be enough reviews. */
const DecisionsAfterReviews = [
	'accept',
	'newReviewRound',
	'requestRevisions',
	'requestResubmission',
];

/** Takes the decisions of the workflow page: most on a page of their own, some at once. */
export function useWorkflowDecisions({submission, onChange}) {
	const {t} = useLocalize();
	const route = useRoute();
	const router = useRouter();
	const {openDialog, openSideModal, closeSideModal} = useModal();
	const {confirmRequest} = useConfirmedRequest();

	/** The page leads back to the submission, there to whatever stage it is in by then. */
	function openDecisionPage(type, reviewRound) {
		const back = router.resolve({
			query: {...route.query, workflowMenuKey: undefined},
		});

		return router.push({
			path: `/decision/record/${submission.value.id}`,
			query: {
				decision: type,
				reviewRoundId: reviewRound?.id,
				ret: back.fullPath,
			},
		});
	}

	/** @param {Array} decisions - One, or the two of which the editor chooses */
	function choose(decisions, reviewRound) {
		if (decisions.length === 1) {
			return openDecisionPage(decisions[0].type, reviewRound);
		}

		openSideModal(WorkflowRevisionModal, {
			decisions,
			onChosen: (type) => {
				closeSideModal(WorkflowRevisionModal);
				openDecisionPage(type, reviewRound);
			},
		});
	}

	function takeDecision(decisions, reviewRound) {
		const isTooEarly =
			needsMoreReviews(reviewRound) &&
			decisions.some(({like}) => DecisionsAfterReviews.includes(like));

		if (!isTooEarly) {
			return choose(decisions, reviewRound);
		}

		openDialog({
			title: t('dashboard.proceedWithoutMinimumReviews'),
			message: t('dashboard.minimumConfirmedReviewsNotMet'),
			modalStyle: 'negative',
			actions: [
				{
					label: t('common.yesContinue'),
					isWarnable: true,
					callback: (close) => {
						close();
						choose(decisions, reviewRound);
					},
				},
				{label: t('common.cancel'), callback: (close) => close()},
			],
		});
	}

	/** For those that need no letters and no files. */
	function confirmDecision({type, label, description}) {
		confirmRequest({
			title: label,
			message: description,
			path: `submissions/${submission.value.id}/decisions`,
			method: 'POST',
			body: {decision: type},
			confirmLabel: t('common.confirm'),
			modalStyle: 'primary',
			onDone: onChange,
		});
	}

	return {takeDecision, confirmDecision};
}
