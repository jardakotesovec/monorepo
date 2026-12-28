import {useLocalize} from '@/composables/useLocalize';

/**
 * All functions get `submission`, `stage`, `reviewRound`, and `response`: what
 * the authors answered, or null.
 */
export function useAuthorResponseRequestManagerConfig() {
	const {t} = useLocalize();

	function getColumns({response}) {
		return [
			{
				header: t('user.role.author'),
				component: 'AuthorResponseRequestManagerCellAuthor',
			},
			{
				header: t('editor.submission.reviewRound.responseStatus'),
				component: 'AuthorResponseRequestManagerCellStatus',
			},
			...(response
				? [
						{
							header: t('grid.columns.actions'),
							component: 'AuthorResponseRequestManagerCellPrimaryActions',
						},
						{
							header: t('common.moreActions'),
							component: 'AuthorResponseRequestManagerCellMoreActions',
							headerSrOnly: true,
						},
					]
				: []),
		];
	}

	/** Any author answers for all, so only the row of that one has actions. */
	const isAnswerOf = ({response, author}) =>
		response?.submittedById === author.id;

	function getAuthorItemPrimaryActions(args) {
		return isAnswerOf(args)
			? [
					{
						label: t(
							'editor.submission.reviewRound.authorResponse.viewResponse',
						),
						name: 'responseView',
					},
				]
			: [];
	}

	function getAuthorItemActions(args) {
		if (!isAnswerOf(args)) {
			return [];
		}
		const {can} = args.response;

		return [
			{label: t('common.view'), icon: 'View', name: 'responseView'},
			can.revertConfirmation && {
				label: t('editor.review.revertDecision'),
				icon: 'History',
				name: 'responseRevert',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'responseDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	/** @param {Object} args - Also `authors`: those who would be asked */
	function getTopItems({reviewRound, authors}) {
		return reviewRound.can.manageAuthorResponse
			? [
					{
						component: 'AuthorResponseRequestManagerActionButton',
						props: {
							label: t('editor.submission.reviewRound.RequestResponse'),
							action: 'responseRequest',
							isDisabled:
								!reviewRound.can.requestAuthorResponse || !authors.length,
						},
					},
				]
			: [];
	}

	return {
		getColumns,
		getTopItems,
		getAuthorItemPrimaryActions,
		getAuthorItemActions,
	};
}
