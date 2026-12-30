import {useLocalize} from '@/composables/useLocalize';
import {getStageNames} from '@/utils/stages';

const {tk} = useLocalize();

/**
 * The lists of files of a submission, by the names with which they are put on a
 * page. `fileStage` is the place of the files, `stage` the stage of the workflow
 * that shows them. Files get into a list with an upload, or also from other
 * lists where `selectTitleKey` is given. `groupTitleKey` is the name among other lists.
 * With `isDescribed` the description is
 * not true for every round. The API has the oldest first, `isNewestFirst` turns it round.
 */
const reviewRevisions = {
	titleKey: tk('fileManager.revisionsUploaded'),
	groupTitleKey: tk('editor.submission.revisions'),
	descriptionKey: tk('fileManager.revisionsUploadedDescription'),
	isDescribed: (reviewRound) => !!reviewRound?.wereRevisionsRequested,
	uploadTitleKey: tk('common.upload.addFile'),
};

const filesForReview = {
	titleKey: tk('fileManager.filesForReview'),
	descriptionKey: tk('fileManager.filesForReviewDescription'),
	selectTitleKey: tk('editor.submission.review.currentFiles'),
	uploadTitleKey: tk('editor.submissionReview.uploadFile'),
	savedMessageKey: tk('notification.updatedReviewFiles'),
};

export const fileLists = {
	SUBMISSION_FILES: {
		stage: 'submission',
		fileStage: 'submission',
		titleKey: tk('submission.submit.submissionFiles'),
		descriptionKey: tk('fileManager.submissionFilesDescription'),
		uploadTitleKey: tk('submission.submit.uploadSubmissionFile'),
		hasDownloadAll: true,
	},
	INTERNAL_REVIEW_REVISIONS: {
		stage: 'internalReview',
		fileStage: 'internalReviewRevision',
		...reviewRevisions,
	},
	INTERNAL_REVIEW_FILES: {
		stage: 'internalReview',
		fileStage: 'internalReviewFile',
		...filesForReview,
	},
	WORKFLOW_REVIEW_REVISIONS: {
		stage: 'review',
		fileStage: 'reviewRevision',
		...reviewRevisions,
	},
	EDITOR_REVIEW_FILES: {
		stage: 'review',
		fileStage: 'reviewFile',
		...filesForReview,
	},
	FINAL_DRAFT_FILES: {
		stage: 'copyediting',
		fileStage: 'copyeditingDraft',
		titleKey: tk('submission.finalDraft'),
		descriptionKey: tk('fileManager.draftFilesDescription'),
		selectTitleKey: tk('editor.submission.uploadSelectFiles'),
		uploadTitleKey: tk('common.upload.addFile'),
	},
	COPYEDITED_FILES: {
		stage: 'copyediting',
		fileStage: 'copyedited',
		titleKey: tk('fileManager.copyeditedFiles'),
		descriptionKey: tk('fileManager.copyeditedFilesDescription'),
		selectTitleKey: tk('editor.submission.uploadSelectFiles'),
		uploadTitleKey: tk('submission.upload.copyeditedVersion'),
	},
	PRODUCTION_READY_FILES: {
		stage: 'production',
		fileStage: 'productionReady',
		titleKey: tk('editor.submission.production.productionReadyFiles'),
		descriptionKey: tk('fileManager.productionReadyFilesDescription'),
		uploadTitleKey: tk('submission.upload.productionReady'),
		hasDownloadAll: true,
	},
	REVIEWER_ATTACHMENT_FILES: {
		stage: 'review',
		fileStage: 'reviewAttachment',
		titleKey: tk('reviewer.submission.reviewerFiles'),
		uploadTitleKey: tk('common.upload.addFile'),
		isNewestFirst: true,
	},
};

/** The kinds of files in the stages that this application has */
export function getFileStages() {
	return Object.values(fileLists)
		.filter(({stage}) => getStageNames().includes(stage))
		.map(({fileStage}) => fileStage);
}

/** What authors send in answer to the reviews */
export function isRevision(fileStage) {
	return ['internalReviewRevision', 'reviewRevision'].includes(fileStage);
}

/** Where the revisions of a review stage go */
export function getRevisionsOf(stage) {
	return Object.values(fileLists).find(
		(list) => list.stage === stage && isRevision(list.fileStage),
	)?.fileStage;
}

/** The name of a list where it stands among others */
export function getGroupTitleKey({titleKey, groupTitleKey}) {
	return groupTitleKey ?? titleKey;
}

/** The list of a kind of files, or undefined for those that no manager shows, e.g. galleys */
export function getFileList(fileStage) {
	return Object.values(fileLists).find((list) => list.fileStage === fileStage);
}

/**
 * What files of a list are attached to, with the names of the API: those of the
 * review to a round, those of a reviewer to the review.
 */
export function getFileOwner(fileStage, {reviewRoundId, reviewAssignmentId}) {
	if (fileStage === 'reviewAttachment') {
		return {reviewAssignmentId};
	}
	return [
		'internalReviewFile',
		'internalReviewRevision',
		'reviewFile',
		'reviewRevision',
	].includes(fileStage)
		? {reviewRoundId}
		: {};
}

/**
 * Files in groups by the lists they are in, those of the review by round too, in
 * the order of the workflow
 *
 * @param {Array} files - From the API
 * @param {Array} reviewRounds - `[{id, round}]`
 * @return {Array} `[{key, fileStage, reviewRoundId, round, titleKey, files}]`
 */
export function groupByList(files, reviewRounds = []) {
	const roundOf = (id) => reviewRounds.find((round) => round.id === id)?.round;

	return Object.values(fileLists).flatMap((list) => {
		const {fileStage} = list;
		const byRound = Object.groupBy(
			files.filter((file) => file.fileStage === fileStage),
			({reviewRoundId}) => reviewRoundId ?? '',
		);

		return Object.values(byRound).map((files) => {
			const {reviewRoundId} = files[0];
			return {
				key: [fileStage, reviewRoundId].filter(Boolean).join('-'),
				fileStage,
				reviewRoundId,
				round: roundOf(reviewRoundId),
				titleKey: getGroupTitleKey(list),
				files,
			};
		});
	});
}
