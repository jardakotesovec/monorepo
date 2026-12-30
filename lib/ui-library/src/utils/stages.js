/** For Storybook */
const UsualStages = [
	{stage: 'submission', label: 'Submission', isReview: false},
	{stage: 'review', label: 'Review', isReview: true},
	{stage: 'copyediting', label: 'Copyediting', isReview: false},
	{stage: 'production', label: 'Production', isReview: false},
];

/**
 * The stages through which a submission goes in this application, in this order:
 * `[{stage, label, isReview}]`. They come from the server, see runtime.js: a press
 * has two reviews. `done` comes after them and has no page.
 */
export function getStages() {
	return (typeof pkp !== 'undefined' && pkp.site?.stages) || UsualStages;
}

export const getStageNames = () => getStages().map(({stage}) => stage);

/** Has rounds and reviewers. Ask this and not for the name of one stage. */
export function isReviewStage(name) {
	return getStages().some(({stage, isReview}) => stage === name && isReview);
}

/** A preprint server has none, so its forms do not speak of them. */
export const hasReviews = () => getStages().some(({isReview}) => isReview);

/** Is the first stage before the second one? */
export function isStageBefore(stage, other) {
	const order = [...getStageNames(), 'done'];
	return order.indexOf(stage) < order.indexOf(other);
}
