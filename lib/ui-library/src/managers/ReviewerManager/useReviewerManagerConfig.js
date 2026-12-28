import {useLocalize} from '@/composables/useLocalize';
import {useDate} from '@/composables/useDate';

/** What plugins can change with useExtender(): the columns, the texts and the actions. */
export function useReviewerManagerConfig() {
	const {t, localize} = useLocalize();
	const {formatShortDate} = useDate();

	function getColumns() {
		return [
			{
				header: t('user.role.reviewer'),
				component: 'ReviewerManagerCellReviewer',
			},
			{
				header: t('reviewerManager.reviewerStatus'),
				component: 'ReviewerManagerCellStatus',
			},
			{
				header: t('common.type'),
				component: 'ReviewerManagerCellReviewType',
			},
			{
				header: t('grid.columns.actions'),
				component: 'ReviewerManagerCellPrimaryActions',
			},
			{
				header: t('common.moreActions'),
				headerSrOnly: true,
				component: 'ReviewerManagerCellActions',
			},
		];
	}

	function getTopItems({reviewRound}) {
		return reviewRound.can.assignReviewer
			? [
					{
						component: 'ReviewerManagerActionButton',
						props: {
							label: t('editor.submission.addReviewer'),
							action: 'reviewerAddReviewer',
						},
					},
				]
			: [];
	}

	function getStatusProps(reviewAssignment) {
		const {status, responseDueDate, dueDate} = reviewAssignment;
		const responseDue = t('editor.review.responseDue', {
			date: formatShortDate(responseDueDate),
		});
		const reviewDue = t('editor.review.reviewDue', {
			date: formatShortDate(dueDate),
		});

		switch (status) {
			case 'awaitingResponse':
				return {
					title: t('editor.review.requestSent'),
					description: responseDue,
				};
			case 'requestResent':
				return {
					title: t('editor.review.ReviewerResendRequest'),
					description: responseDue,
				};
			case 'responseOverdue':
				return {
					title: t('common.overdue'),
					isNegative: true,
					description: responseDue,
				};
			case 'accepted':
				return {
					title: t('editor.review.requestAccepted'),
					description: reviewDue,
				};
			case 'reviewOverdue':
				return {
					title: t('common.overdue'),
					isNegative: true,
					description: reviewDue,
				};
			case 'declined':
				return {
					title: t('editor.review.requestDeclined'),
					tooltip: t('editor.review.requestDeclined.tooltip'),
				};
			case 'cancelled':
				return {
					title: t('editor.review.requestCancelled'),
					tooltip: t('editor.review.requestCancelled.tooltip'),
				};
			case 'received':
				return {title: t('editor.review.reviewSubmitted')};
			case 'viewed':
				return {title: t('editor.review.reviewViewed')};
			case 'complete':
				return {title: t('common.complete')};
			case 'thanked':
				return {title: t('editor.review.reviewerThanked')};
		}
	}

	function getCellStatusItems({reviewAssignment}) {
		const {recommendation, hasCompetingInterests} = reviewAssignment;

		return [
			{
				component: 'ReviewerManagerCellStatusInfo',
				props: {
					...getStatusProps(reviewAssignment),
					recommendation: recommendation && localize(recommendation.title),
					competingInterests: hasCompetingInterests
						? t('reviewer.competingInterests')
						: null,
				},
			},
		];
	}

	/** The next thing to do. What is possible is in `availableActions`. */
	function getItemPrimaryActions({reviewAssignment}) {
		const {availableActions, status} = reviewAssignment;
		const can = (action) => availableActions.includes(action);

		return [
			can('remind') && {
				label: t('editor.review.sendReminder'),
				name: 'reviewerSendReminder',
			},
			['received', 'viewed'].includes(status) && {
				label: t('editor.review.readReview'),
				name: 'reviewerReviewDetails',
			},
			can('thank') && {
				label: t('editor.review.thankReviewer'),
				name: 'reviewerThankReviewer',
			},
			can('revertConfirmation') && {
				label: t('editor.review.revertDecision'),
				name: 'reviewerRevertConsider',
			},
		].filter(Boolean);
	}

	function getItemActions({reviewAssignment}) {
		const {availableActions, status, reviewer} = reviewAssignment;
		const can = (action) => availableActions.includes(action);

		return [
			status !== 'cancelled' && {
				label: t('editor.review.reviewDetails'),
				name: 'reviewerReviewDetails',
				icon: 'View',
			},
			can('edit') && {
				label: t('common.edit'),
				name: 'reviewerEditReview',
				icon: 'Edit',
			},
			can('cancel') && {
				label: t('editor.review.cancelReviewer'),
				name: 'reviewerCancelReviewer',
				icon: 'Cancel',
				isWarnable: true,
			},
			can('unassign') && {
				label: t('editor.review.unassignReviewer'),
				name: 'reviewerUnassignReviewer',
				icon: 'Cancel',
				isWarnable: true,
			},
			can('reinstate') && {
				label: t('editor.review.reinstateReviewer'),
				name: 'reviewerReinstateReviewer',
				icon: 'ReinstateReviewer',
			},
			can('message') && {
				label: t('editor.review.emailReviewer'),
				name: 'reviewerEmailReviewer',
				icon: 'Email',
			},
			{
				label: t('submission.history'),
				name: 'reviewerReviewHistory',
				icon: 'History',
			},
			reviewer?.can.impersonate && {
				label: t('grid.action.logInAs'),
				name: 'reviewerLoginAs',
				icon: 'LoginAs',
			},
			reviewer?.can.viewEditorialNotes && {
				label: t('user.gossip'),
				name: 'reviewerEditorialNotes',
				icon: 'DefaultDocument',
			},
			can('resend') && {
				label: t('editor.review.resendRequestReviewer'),
				name: 'reviewerResendRequest',
				icon: 'ReviewSent',
			},
			can('answer') && {
				label: t('editor.review.logResponse'),
				name: 'reviewerLogResponse',
				icon: 'ReviewAssignments',
			},
			can('sendToOrcid') && {
				label: t('dashboard.reviewAssignment.action.sendReviewToOrcid'),
				name: 'reviewerSendToOrcid',
				icon: 'Orcid',
			},
		].filter(Boolean);
	}

	return {
		getTopItems,
		getItemActions,
		getItemPrimaryActions,
		getCellStatusItems,
		getColumns,
	};
}
