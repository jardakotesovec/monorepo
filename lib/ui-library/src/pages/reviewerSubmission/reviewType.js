/** How much reviewer and authors know of each other */
export function getReviewType(reviewMethod, t) {
	switch (reviewMethod) {
		case 'doubleAnonymous':
			return t('editor.submissionReview.doubleAnonymous');
		case 'anonymous':
			return t('editor.submissionReview.anonymous');
		default:
			return t('editor.submissionReview.open');
	}
}
