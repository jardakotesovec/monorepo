import {useLocalize} from './useLocalize';

const {t, tk} = useLocalize();

/** The stages through which a submission goes, in this order. `done` comes after them and has no page. */
export const WorkflowStages = [
	'submission',
	'review',
	'copyediting',
	'production',
];

const StageOrder = [...WorkflowStages, 'done'];

/** Is the first stage before the second one? */
export function isStageBefore(stage, other) {
	return StageOrder.indexOf(stage) < StageOrder.indexOf(other);
}

/** Where a submission is, for `StageBubble`: its stage together with its status. */
export const ExtendedStagesLabels = {
	incomplete: tk('submissions.incomplete'),
	submission: tk('manager.publication.submissionStage'),
	externalReview: tk('submission.stage.externalReviewWithRound'),
	editing: tk('submission.copyediting'),
	productionQueued: tk('manager.publication.productionStage'),
	productionScheduled: tk('submission.status.scheduled'),
	productionPublished: tk('submission.stage.published'),
	declined: tk('submissions.declined'),
};

const ExtendedStageOfStatus = {
	declined: 'declined',
	scheduled: 'productionScheduled',
	published: 'productionPublished',
};

const ExtendedStageOfStage = {
	submission: 'submission',
	review: 'externalReview',
	copyediting: 'editing',
	production: 'productionQueued',
	done: 'productionPublished',
};

/** The reviewer has submitted the review. */
export const CompletedReviewAssignmentStatuses = [
	'received',
	'viewed',
	'complete',
	'thanked',
];

/** An editor has confirmed the review. */
export const ConfirmedReviewAssignmentStatuses = ['complete', 'thanked'];

/** Nobody waits for this review any more. */
export const IgnoredReviewAssignmentStatuses = ['declined', 'cancelled'];

/**
 * Answers to questions about a submission as `submissions`, `me/submissions`
 * and `submissions/{id}` of the API give it. What the user may do with it is in
 * its `can` and in the `can` of its `stages`.
 */
export function useSubmission() {
	function getExtendedStage(submission) {
		if (submission.isDraft) {
			return 'incomplete';
		}
		// A version can wait for its issue while the submission is reviewed again.
		const isAtWork =
			submission.status !== 'declined' &&
			['submission', 'review'].includes(submission.stage);
		return (
			(!isAtWork && ExtendedStageOfStatus[submission.status]) ||
			ExtendedStageOfStage[submission.stage]
		);
	}

	/** E.g. "Review (Round 2)". Who has no access to the review does not get the round from the API. */
	function getExtendedStageLabel(submission) {
		const stage = getExtendedStage(submission);
		if (stage === 'externalReview' && !submission.reviewRound) {
			return t('submission.review');
		}
		return t(ExtendedStagesLabels[stage], {
			round: submission.reviewRound?.round,
		});
	}

	/** The entry of `submission.stages`: its label and what the user may do there. */
	function getStage(submission, stage) {
		return submission.stages.find((entry) => entry.stage === stage);
	}

	/** The present stage, or the last one before it was done. An article can be published from any of them. */
	const getLastStage = ({stage, stageBeforeDone}) =>
		stage === 'done' ? (stageBeforeDone ?? 'production') : stage;

	function hasSubmissionPassedStage(submission, stage) {
		return isStageBefore(stage, getLastStage(submission));
	}

	/** A submission can go on without a review, so a later stage does not mean that there was one. */
	function hasNotSubmissionStartedStage(submission, stage) {
		if (stage === 'review') {
			return !submission.reviewRound && submission.stage !== 'review';
		}
		const isPublished = submission.stage === 'done' && stage === 'production';
		return !isPublished && isStageBefore(getLastStage(submission), stage);
	}

	/** The version that was made last. `currentPublication` is the one that readers see, if there is one. */
	function getLatestPublication(submission) {
		return submission.publications.reduce((latest, publication) =>
			publication.id > latest.id ? publication : latest,
		);
	}

	return {
		getExtendedStage,
		getExtendedStageLabel,
		getStage,
		getLastStage,
		hasSubmissionPassedStage,
		hasNotSubmissionStartedStage,
		getLatestPublication,
	};
}
