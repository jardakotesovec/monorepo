import {useLocalize} from '@/composables/useLocalize';
import {useDate} from '@/composables/useDate';
import {getRevisionsOf} from '@/managers/FileManager/fileLists.js';

/** The buttons that go with what the API says about a submission, by its code. */
const NoticeButtons = {
	incomplete: {
		label: ({t}) => t('submission.list.completeSubmission'),
		action: 'openSubmissionWizard',
		replacesText: true,
	},
	assignEditor: {
		label: ({t}) => t('submission.list.assignEditor'),
		action: 'participantAssign',
		replacesText: true,
	},
	assignReviewers: {
		label: ({t}) => t('dashboard.assignReviewers'),
		action: 'reviewerAddReviewer',
		replacesText: true,
	},
	revisionsRequested: {
		label: ({t}) => t('dashboard.submitRevisions'),
		action: 'fileUpload',
		getActionArgs: ({stage}) => ({fileStage: getRevisionsOf(stage)}),
	},
};

/** With these the single reviews are not what the editor has to look at now. */
const NoticesWithoutReviews = [
	'declined',
	'resubmissionRequested',
	'newReviewRound',
	'pendingRecommendations',
	'recommendationsReady',
	'recommendationsCompleted',
	'recommendationMade',
];

/** The manager sees these submissions in the list, but another editor has to handle them. */
const NoticesOfOthers = ['ownSubmission', 'ownReview'];

/** What plugins can change with `extender.extendFn()`. `list` is `editorial`, `reviewAssignments` or `mySubmissions`. */
export function useDashboardConfig() {
	const {t} = useLocalize();
	const {formatShortDate} = useDate();

	function getLeftControls({list}) {
		return [
			{component: 'DashboardControlFilters'},
			list !== 'reviewAssignments' && {
				component: 'DashboardControlBulkActions',
			},
			list !== 'reviewAssignments' && {
				component: 'DashboardControlBulkDeleteButton',
			},
		].filter(Boolean);
	}

	function getRightControls({view}) {
		// The search box in the menu belongs to the results of the search.
		return view === 'search' ? [] : [{component: 'DashboardControlSearch'}];
	}

	function getColumns({list}) {
		if (list === 'reviewAssignments') {
			return [
				{
					id: 'submissionId',
					header: t('common.id'),
					component: 'DashboardCellId',
					sortable: true,
				},
				{
					id: 'title',
					header: t('navigation.submissions'),
					component: 'DashboardCellReviewAssignmentTitle',
				},
				{
					id: 'activity',
					header: t('stats.editorialActivity'),
					component: 'DashboardCellReviewAssignmentActivity',
				},
				{
					id: 'actions',
					header: t('admin.jobs.list.actions'),
					component: 'DashboardCellReviewAssignmentActions',
				},
			];
		}

		return [
			{
				id: 'id',
				header: t('common.id'),
				component: 'DashboardCellId',
				sortable: true,
			},
			{
				id: 'title',
				header: t('navigation.submissions'),
				component: 'DashboardCellSubmissionTitle',
			},
			{
				id: 'stage',
				header: t('workflow.stage'),
				component: 'DashboardCellSubmissionStage',
			},
			list === 'editorial' && {
				id: 'lastActivityAt',
				header: t('editor.submission.days'),
				component: 'DashboardCellSubmissionDays',
				sortable: true,
			},
			{
				id: 'activity',
				header: t('stats.editorialActivity'),
				component: 'DashboardCellSubmissionActivity',
			},
			{
				id: 'actions',
				header: t('admin.jobs.list.actions'),
				component: 'DashboardCellSubmissionActions',
			},
		].filter(Boolean);
	}

	/** What the column with the activity says: what to do next, and the reviews. */
	function getSubmissionActivity({submission}) {
		const activity = submission.notices.map(({code, text, isAction}) => {
			const button = isAction ? NoticeButtons[code] : null;

			return {
				component: 'DashboardActivityNotice',
				props: {
					text: button?.replacesText ? null : text,
					actionLabel: button?.label({t}),
					actionName: button?.action,
					actionArgs: button?.getActionArgs?.(submission),
					submission,
				},
			};
		});

		const showsReviews =
			submission.reviews?.assignments.length &&
			!submission.notices.some(({code}) =>
				NoticesWithoutReviews.includes(code),
			);

		return [
			...activity,
			showsReviews && {
				component: 'DashboardActivityReviews',
				props: {submission},
			},
			submission.openReviews?.length && {
				component: 'DashboardActivityOpenReviews',
				props: {reviews: submission.openReviews},
			},
		].filter(Boolean);
	}

	/** Without a button: a draft is completed in the wizard. */
	function canOpenSubmission({submission}) {
		return (
			submission.can.view &&
			!submission.isDraft &&
			!submission.notices.some(({code}) => NoticesOfOthers.includes(code))
		);
	}

	function getReviewAssignmentActivity({reviewAssignment}) {
		const date = (value) => ({date: formatShortDate(value)});
		const {status, isOverdue} = reviewAssignment;

		switch (status) {
			case 'awaitingResponse':
				return isOverdue
					? t('dashboard.reviewAssignment.deadlineForRespondingAcceptOrDecline')
					: t(
							'dashboard.reviewAssignment.acceptOrDeclineRequestDate',
							date(reviewAssignment.responseDueDate),
						);
			case 'accepted':
				return isOverdue
					? t('dashboard.reviewAssignment.deadlineForCompletingReviewHasPassed')
					: t(
							'dashboard.reviewAssignment.completeReviewByDate',
							date(reviewAssignment.dueDate),
						);
			case 'submitted':
				return t(
					'dashboard.reviewAssignment.reviewSubmitted',
					date(reviewAssignment.submittedAt),
				);
			case 'declined':
				return t(
					'dashboard.reviewAssignment.declined',
					date(reviewAssignment.answeredAt),
				);
			default:
				// The editors have gone on without this review.
				return t('submissions.incomplete');
		}
	}

	/** The label of the button that opens the review, or null if there is nothing to open. */
	function getReviewAssignmentAction({reviewAssignment}) {
		switch (reviewAssignment.status) {
			case 'awaitingResponse':
				return t('dashboard.actions.respondToRequest');
			case 'accepted':
				return t('dashboard.actions.finishReview');
			case 'submitted':
				return t('common.view');
			default:
				return null;
		}
	}

	return {
		getLeftControls,
		getRightControls,
		getColumns,
		getSubmissionActivity,
		canOpenSubmission,
		getReviewAssignmentActivity,
		getReviewAssignmentAction,
	};
}
