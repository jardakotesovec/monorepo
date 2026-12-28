import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the steps of the decision page. */
export function useDecisionPageConfig() {
	const {t} = useLocalize();

	/**
	 * `component` is the name of what is shown in the step. It gets the prop `step`.
	 */
	function getSteps({decision}) {
		const {fee, letters, files} = decision;

		return [
			fee && {
				id: 'fee',
				label: t('editor.article.payment.requestPayment'),
				component: 'DecisionFee',
			},
			letters.authors && {
				id: 'authors',
				label: t('editor.submission.decision.notifyAuthors'),
				component: 'DecisionLetter',
				canBeSkipped: !letters.authors.isRequired,
			},
			letters.reviewers && {
				id: 'reviewers',
				label: t('editor.submission.decision.notifyReviewers'),
				component: 'DecisionLetter',
				canBeSkipped: !letters.reviewers.isRequired,
			},
			letters.editors && {
				id: 'editors',
				label: t('editor.submissionReview.recordRecommendation.notifyEditors'),
				component: 'DecisionLetter',
				canBeSkipped: !letters.editors.isRequired,
			},
			files && {
				id: 'files',
				label: t('editor.submission.selectFiles'),
				component: 'DecisionFiles',
			},
		].filter(Boolean);
	}

	return {getSteps};
}
