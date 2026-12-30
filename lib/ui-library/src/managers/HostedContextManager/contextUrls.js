/** Where a context is in the API. Not below `apiBaseUrl`: contexts belong to no context. */
export function getContextApiUrl(path = '') {
	return `${pkp.site.contextsApiUrl}${path && `/${encodeURIComponent(path)}`}`;
}

/** @param {string} [page] - e.g. `management/settings/wizard` */
export function getContextPageUrl({path}, page = '') {
	return `${pkp.site.baseUrl}/${encodeURIComponent(path)}${page && `/${page}`}`;
}

/** Where administrators set up a context */
export function getWizardUrl(context) {
	return getContextPageUrl(context, 'management/settings/wizard');
}
