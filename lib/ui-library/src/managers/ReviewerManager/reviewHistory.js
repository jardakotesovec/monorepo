/**
 * What has happened to a request to review so far, the oldest first
 *
 * @param {Object} reviewAssignment - From the API
 * @param {Function} t
 * @return {Array<{label: string, date: string}>}
 */
export function getReviewHistory(reviewAssignment, t) {
	return getSteps(reviewAssignment, t)
		.map((event) => ({...event, time: Date.parse(event.date)}))
		.sort((a, b) => a.time - b.time)
		.map(({label, date}) => ({label, date}));
}

/** How far a request has come: a reminder says nothing any more after the answer, however late it was sent. */
export function getLatestStep(reviewAssignment, t) {
	return getSteps(reviewAssignment, t).at(-1);
}

/** What has happened, in the order in which one step follows the other */
function getSteps(reviewAssignment, t) {
	const {
		assignedAt,
		remindedAt,
		answeredAt,
		isDeclined,
		submittedAt,
		confirmedAt,
		thankedAt,
		cancelledAt,
	} = reviewAssignment;

	return [
		{label: t('editor.review.requestSent'), date: assignedAt},
		{label: t('editor.review.reviewerReminded'), date: remindedAt},
		{
			label: isDeclined
				? t('editor.review.requestDeclined')
				: t('editor.review.requestAccepted'),
			date: answeredAt,
		},
		{label: t('editor.review.reviewSubmitted'), date: submittedAt},
		{label: t('editor.review.reviewCompleted'), date: confirmedAt},
		{label: t('editor.review.reviewerThanked'), date: thankedAt},
		{label: t('editor.review.requestCancelled'), date: cancelledAt},
	].filter(({date}) => date);
}
