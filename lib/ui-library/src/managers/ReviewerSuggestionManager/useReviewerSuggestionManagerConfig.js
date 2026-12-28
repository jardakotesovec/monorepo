import {useLocalize} from '@/composables/useLocalize';

export function useReviewerSuggestionManagerConfig() {
	const {t} = useLocalize();

	/** A suggestion becomes a reviewer of the open round. */
	function getItemActions({suggestion, reviewRound}) {
		const account = suggestion.outcome?.account;
		const canAdd =
			reviewRound?.can.assignReviewer &&
			!account?.reviewRoundIds.includes(reviewRound.id) &&
			// Whoever is no reviewer yet has to be made one first.
			(account?.isReviewer || reviewRound.can.createReviewer);

		return canAdd
			? [
					{
						label: t('editor.submission.addReviewer'),
						name: 'reviewerSuggestionApprove',
						icon: 'Add',
					},
				]
			: [];
	}

	return {getItemActions};
}
