/**
 * The types of contributor roles in the API, with the identifiers that people
 * know from Crossref and other services.
 */
const IDENTIFIERS = {
	author: 'AUTHOR',
	editor: 'EDITOR',
	chair: 'CHAIR',
	reviewer: 'REVIEWER',
	reviewAssistant: 'REVIEW_ASSISTANT',
	statisticsReviewer: 'STATS_REVIEWER',
	externalReviewer: 'REVIEWER_EXTERNAL',
	reader: 'READER',
	translator: 'TRANSLATOR',
	other: 'OTHER',
};

export const roleTypes = Object.keys(IDENTIFIERS);

export function getIdentifier(type) {
	return IDENTIFIERS[type] ?? type;
}
