/** The results of the search in the menu, in all submissions the editor can see. The API needs no view for that. */
export const SEARCH_VIEW = 'search';

/** The names of the views in addresses from emails and bookmarks. The others differ only by hyphens. */
const OldViews = {
	'assigned-to-me': 'assigned',
	'incomplete-submissions': 'incomplete',
	'initial-review': 'submission',
	'external-review': 'review',
	'review-all': 'review',
	'reviewer-action-required': 'actionRequired',
	'reviewer-assignments-all': 'all',
	'reviewer-assignments-completed': 'completed',
	'reviewer-assignments-declined': 'declined',
	'reviewer-assignments-published': 'published',
	'reviewer-assignments-archived': 'archived',
};

const OldStages = {
	1: 'submission',
	2: 'internalReview',
	3: 'review',
	4: 'copyediting',
	5: 'production',
};

const OldNames = {searchPhrase: 'search', assignedTo: 'editorIds'};

const camelCase = (name) =>
	name.replace(/-([a-z])/g, (_, letter) => letter.toUpperCase());

/**
 * Addresses of the lists are in emails and bookmarks for years, so the old
 * names in them are still understood.
 *
 * @returns {Object|null} The query with the present names, or null if it has them already
 */
export function upgradeQuery(query) {
	const {currentViewId, sortColumn, sortDirection, ...rest} = query;
	const upgraded = {};

	if (currentViewId) {
		upgraded.view = OldViews[currentViewId] ?? camelCase(currentViewId);
	}
	if (sortColumn) {
		upgraded.sort = `${sortDirection === 'ascending' ? '' : '-'}${sortColumn}`;
	}

	for (const [name, value] of Object.entries(rest)) {
		if (name.endsWith('_label')) {
			continue; // the names of filters come from the API
		}
		upgraded[OldNames[name] ?? name] =
			name === 'workflowMenuKey' ? upgradeMenuKey(value) : value;
	}

	return JSON.stringify(upgraded) === JSON.stringify(query) ? null : upgraded;
}

/** `workflow_3_12` is `workflow_review_12`. */
function upgradeMenuKey(key) {
	return String(key).replace(
		/^workflow_(\d)(?=_|$)/,
		(whole, stage) => `workflow_${OldStages[stage] ?? stage}`,
	);
}

/** `-id` as the table needs it: `{column: 'id', direction: 'descending'}` */
export function parseSort(sort) {
	if (!sort) {
		return {column: '', direction: 'none'};
	}
	return sort.startsWith('-')
		? {column: sort.slice(1), direction: 'descending'}
		: {column: sort, direction: 'ascending'};
}

/** Every click on the head of a column goes one further: descending, ascending, not sorted. */
export function nextSort(sort, column) {
	if (sort === `-${column}`) {
		return column;
	}
	return sort === column ? undefined : `-${column}`;
}

/** The ids of a filter in the address, where one alone is not in an array. */
export function readIds(value) {
	return [value ?? []].flat().map(Number).filter(Boolean);
}
