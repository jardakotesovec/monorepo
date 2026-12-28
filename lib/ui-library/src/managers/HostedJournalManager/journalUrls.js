/** Where a journal is in the API. Not below `apiBaseUrl`: journals belong to no journal. */
export function getJournalApiUrl(path = '') {
	return `${pkp.site.baseUrl}/api/v2/journals${path && `/${encodeURIComponent(path)}`}`;
}

/** @param {string} [page] - e.g. `management/settings/wizard` */
export function getJournalPageUrl({path}, page = '') {
	return `${pkp.site.baseUrl}/${encodeURIComponent(path)}${page && `/${page}`}`;
}

/** Where administrators set up a journal */
export function getWizardUrl(journal) {
	return getJournalPageUrl(journal, 'management/settings/wizard');
}
