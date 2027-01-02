import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmission} from '@/composables/useSubmission';

/** With these statuses the round only waits for reviews, so enough of them matter more. */
const StatusesOfReviewing = [
	'pendingReviewers',
	'pendingReviews',
	'reviewsReady',
	'reviewsCompleted',
	'reviewsOverdue',
];

/** Does the journal want more confirmed reviews before this round is decided? */
export function needsMoreReviews(reviewRound) {
	return (
		!!reviewRound?.reviews &&
		reviewRound.reviews.confirmed < reviewRound.reviews.required
	);
}

/** Tells how it is with a stage, or with a round of reviews. */
export function useWorkflowStatus() {
	const {t} = useLocalize();
	const {formatShortDate} = useDate();
	const {
		hasNotSubmissionStartedStage,
		hasSubmissionPassedStage,
		getLastStage,
		getStage,
	} = useSubmission();

	function getStageStatus({submission, stage, reviewRound, isLastRound}) {
		if (hasNotSubmissionStartedStage(submission, stage)) {
			return t('workflow.stageNotStarted', {
				stage: getStage(submission, stage).label,
			});
		}
		if (hasSubmissionPassedStage(submission, stage)) {
			const present = {
				stage: getStage(submission, getLastStage(submission)).label,
			};
			return reviewRound && !isLastRound
				? t('workflow.submissionNextReviewRoundInFutureStage', present)
				: t('workflow.submissionInFutureStage', present);
		}
		if (reviewRound && !reviewRound.isCurrent) {
			return t('workflow.submissionInNextReviewRound');
		}
		if (submission.stage === 'done' && submission.status === 'published') {
			return t('editor.submission.workflowDecision.submission.published');
		}
		return null;
	}

	function getRoundStatus({reviews, status, statusText}) {
		if (!reviews?.required) {
			return [statusText];
		}

		const isEnough = reviews.confirmed >= reviews.required;
		return [
			t('dashboard.minimumConfirmedReviewsRequired', {
				number: reviews.required,
			}),
			isEnough && StatusesOfReviewing.includes(status)
				? t('dashboard.minimumReviewsConfirmedDecisionNeeded')
				: // "Completed" would sound as if no more were needed.
					(isEnough || status !== 'reviewsCompleted') && statusText,
		];
	}

	/** Until an editor has confirmed the answer of the authors to the reviews. */
	function getResponseStatus({authorResponse, can}, isEditorial) {
		const {requestedAt, submittedAt, submittedBy, isConfirmed} = authorResponse;
		if (isConfirmed) {
			return null;
		}
		if (isEditorial) {
			return (
				can.manageAuthorResponse &&
				submittedAt &&
				t('editor.submission.roundStatus.authorResponseSubmitted', {
					userFullName: submittedBy,
				})
			);
		}
		if (submittedAt) {
			return t('submission.reviewRound.authorResponse.submittedByYouOn', {
				date: formatShortDate(submittedAt),
			});
		}
		return (
			requestedAt && t('submission.reviewRound.authorResponse.requestedFromYou')
		);
	}

	/**
	 * `isLastRound` is for the stage: a press has two with reviews, and only the last
	 * round of the later one can be the current one.
	 *
	 * @returns {Object} `{heading, lines}`. Without lines there is nothing to tell.
	 */
	function getStatus({
		submission,
		stage,
		reviewRound,
		isLastRound,
		isEditorial,
	}) {
		const stageStatus = getStageStatus({
			submission,
			stage,
			reviewRound,
			isLastRound,
		});
		const lines = [
			stageStatus,
			...(reviewRound && !stageStatus ? getRoundStatus(reviewRound) : []),
			reviewRound && getResponseStatus(reviewRound, isEditorial),
		].filter(Boolean);

		return {
			heading:
				reviewRound && !stageStatus
					? t('notification.type.roundStatusTitle', {round: reviewRound.round})
					: t('common.status'),
			lines,
		};
	}

	return {getStatus};
}
