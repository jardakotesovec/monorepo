import {useModal} from '@/composables/useModal';
import ActivityLogModal from '@/managers/ActivityManager/ActivityLogModal.vue';
import {getFileList, getFileOwner} from '@/managers/FileManager/fileLists.js';
import {useFileManagerActions} from '@/managers/FileManager/useFileManagerActions.js';
import SubmissionLibraryModal from '@/managers/LibraryFileManager/SubmissionLibraryModal.vue';
import {useParticipantManagerActions} from '@/managers/ParticipantManager/useParticipantManagerActions.js';
import {useReviewerManagerActions} from '@/managers/ReviewerManager/useReviewerManagerActions.js';
import {t} from '@/utils/i18n';
import {publicationActions} from './publication/publicationActions.js';

/**
 * What can be done with a submission, for the buttons of the workflow page and
 * for those in the rows of the dashboards. Whoever makes the window that does
 * it adds it here, by the name of the action:
 *
 *     participantAssign: ({submission, stage}, onChange) => …
 *
 * A function gets
 * - `submission`: the entry of the list, or on the workflow page `submissions/{id}`
 * - `stage`: the stage on the screen; in a list the present one
 * - `reviewRound`: the round that belongs to it, or null
 * - `reviewAssignment`: the entry of `reviews.assignments` that was chosen in a list
 * - `publication`: the version on the screen, or null; never in a list
 * - `navigateToMenu(key)`: opens something in the menu of the workflow page; never in a list
 * - and what the button adds, e.g. `fileStage`
 *
 * and calls `onChange()` when something has changed. The buttons ask for:
 *
 * - `activityLogOpen`, `libraryOpen`, `languageChange`, `versionCreate`
 * - `publicationPublish`, `publicationUnpublish`, which also unschedules
 * - `fileUpload` with `fileStage`
 * - only in lists: `participantAssign`, `reviewerAddReviewer`,
 *   `reviewerResendRequest`, `reviewerReinstateReviewer`, `reviewerEditReview`,
 *   `reviewerReviewDetails`, `reviewerCancelReviewer`, `reviewerUnassignReviewer`
 *
 * For actions that are not here a list opens the submission, and the button on
 * the workflow page cannot be pressed.
 */
export const submissionActions = {
	...pickReviewerActions([
		'reviewerAddReviewer',
		'reviewerResendRequest',
		'reviewerReinstateReviewer',
		'reviewerEditReview',
		'reviewerReviewDetails',
		'reviewerCancelReviewer',
		'reviewerUnassignReviewer',
	]),

	...publicationActions,

	activityLogOpen: ({submission}) => {
		const {openSideModal} = useModal();
		openSideModal(ActivityLogModal, {
			title: t('submission.list.infoCenter'),
			submission,
			path: `submissions/${submission.id}`,
		});
	},

	libraryOpen: ({submission}) => {
		const {openSideModal} = useModal();
		openSideModal(SubmissionLibraryModal, {submissionId: submission.id});
	},

	participantAssign: (args, onChange) =>
		useParticipantManagerActions().participantAssign(args, onChange),

	fileUpload: ({submission, reviewRound, fileStage}, onChange) => {
		const {uploadTitleKey, selectTitleKey} = getFileList(fileStage);
		useFileManagerActions().fileUpload(
			{
				submission,
				fileStage,
				owner: getFileOwner(fileStage, {reviewRoundId: reviewRound?.id}),
				title: t(uploadTitleKey ?? selectTitleKey, {
					round: reviewRound?.round,
				}),
			},
			onChange,
		);
	},
};

/** Those of the reviewer manager, which are only set up when one of them is used */
function pickReviewerActions(names) {
	return Object.fromEntries(
		names.map((name) => [
			name,
			(args, onChange) => useReviewerManagerActions()[name](args, onChange),
		]),
	);
}
