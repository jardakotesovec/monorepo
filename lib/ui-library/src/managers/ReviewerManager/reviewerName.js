/** Those who must not know who reviews get no `reviewer` from the API. */
export function getReviewerName({reviewer}, t) {
	return reviewer?.name ?? t('editor.review.anonymousReviewer');
}

/** With the address, for those who get it from the API */
export function withAddress(name, {email} = {}, t) {
	return email
		? t('common.withParenthesis', {item: name, inParenthesis: email})
		: name;
}
