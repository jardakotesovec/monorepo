import {SEARCH_VIEW} from '@/pages/dashboard/dashboardAddress';
import {t} from '@/utils/i18n';
import {hasReviews} from '@/utils/stages';

/**
 * The lists of submissions for a user, by their names in submissionViewsStore.js.
 * There can be roles of reviewers also where nothing is reviewed.
 */
export function getSubmissionLists({can, hasRole}) {
	return [
		can('useEditorialTools') && 'editorial',
		hasRole('reviewer') && hasReviews() && 'reviewAssignments',
		hasRole('author') && 'mySubmissions',
	].filter(Boolean);
}

/** What should not wait stands out. */
const UrgentViews = {
	editorial: ['reviewsOverdue'],
	reviewAssignments: ['actionRequired'],
	mySubmissions: [],
};

/** A list with an entry for each of its views. They come later than the rest of the menu. */
function getSubmissionList(list, {views, searchPhrase, ...item}) {
	return {
		key: `dashboard.${list}`,
		...item,
		isGroup: true,
		items: [
			list === 'editorial' && {
				key: `dashboard.${list}.${SEARCH_VIEW}`,
				label: t('editor.submission.searchGlobal'),
				searchLabel: t('editor.submission.searchGlobal'),
				itemType: 'search',
				searchPhrase,
				isShown: true,
			},
			...(views[list] ?? []).map(({view, label, count}) => ({
				key: `dashboard.${list}.${view}`,
				label,
				route: `dashboard.${list}`,
				query: {view},
				badge: {
					slot: String(count),
					...(UrgentViews[list].includes(view) &&
						count > 0 && {colorVariant: 'attention-bg'}),
				},
				isShown: true,
			})),
		].filter(Boolean),
	};
}

/** The entries that every application begins its menu with: the lists of submissions, and a new one. */
export function getWorkItems({
	user,
	can,
	hasRole,
	views = {},
	searchPhrase = '',
}) {
	const {features} = user.context;
	const lists = getSubmissionLists({can, hasRole});

	return [
		...[
			['editorial', t('navigation.dashboards'), 'Dashboard'],
			[
				'reviewAssignments',
				t('navigation.reviewAssignments'),
				'ReviewAssignments',
			],
			['mySubmissions', t('navigation.mySubmissions'), 'MySubmissions'],
		]
			.filter(([list]) => lists.includes(list))
			.map(([list, label, icon]) =>
				getSubmissionList(list, {label, icon, views, searchPhrase}),
			),
		{
			key: 'submission',
			label: t('dashboard.startNewSubmission'),
			icon: 'DefaultDocument',
			route: 'submission.start',
			isShown: features.submissions,
		},
	];
}

/** Leaves out what is not clearly allowed, and groups of which nothing is left. `isGroup` stays: its entries come. */
export function keepShown(items) {
	return items.flatMap(({isShown, isGroup, items: children, ...item}) => {
		if (!children) {
			return isShown ? [item] : [];
		}

		const shown = keepShown(children);
		return shown.length || isGroup ? [{...item, items: shown}] : [];
	});
}

/**
 * The entry to which a page belongs, or null. The pages below another belong to
 * the same entry: "issues.edit" to "issues". A list without a view shows its first one.
 */
export function findActiveKey(items, {name, query}) {
	const keys = items.flatMap(({key, items: children}) => [
		key,
		...(children ?? []).map((child) => child.key),
	]);
	const parts = String(name ?? '').split('.');

	if (parts[0] === 'dashboard') {
		const group = items.find(({key}) => key === name);
		const wanted = `${name}.${query.view}`;
		return keys.includes(wanted)
			? wanted
			: (group?.items.find((item) => item.route)?.key ?? null);
	}

	while (parts.length) {
		const key = parts.join('.');
		if (keys.includes(key)) {
			return key;
		}
		parts.pop();
	}
	return null;
}

/** The group with the entry, or the entry itself if it stands alone. */
export function findGroup(items, key) {
	return items.find(
		(item) =>
			item.key === key || item.items?.some((child) => child.key === key),
	);
}
