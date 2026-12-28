import {SEARCH_VIEW} from '@/pages/dashboard/dashboardAddress';
import {t} from '@/utils/i18n';

/** The lists of submissions for a user, by their names in submissionViewsStore.js. */
export function getSubmissionLists({can, hasRole}) {
	return [
		can('useEditorialTools') && 'editorial',
		hasRole('reviewer') && 'reviewAssignments',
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

/**
 * The main menu for a user, from what they may do and what the journal uses.
 *
 * `user`, `can` and `hasRole` come from the session store, `views` from the store of
 * the lists of submissions. An entry has a `route` name of the router, maybe with a
 * `query`, or a `link` to another part of the application; a group has `items` and
 * is left out when none is left.
 */
export function getMenuItems({
	user,
	can,
	hasRole,
	views = {},
	searchPhrase = '',
}) {
	const {features} = user.journal;
	const canConfigure = can('manageSettings');
	const lists = getSubmissionLists({can, hasRole});

	return prune([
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
			key: 'submit',
			label: t('dashboard.startNewSubmission'),
			icon: 'DefaultDocument',
			route: 'submission.start',
			isShown: features.submissions,
		},
		{
			key: 'announcements',
			label: t('announcement.announcements'),
			icon: 'Announcements',
			route: 'announcements',
			isShown: features.announcements && can('manageAnnouncements'),
		},
		{
			key: 'dois',
			label: t('doi.manager.displayName'),
			icon: 'NavDoi',
			route: 'dois',
			isShown: features.dois && can('manageDois'),
		},
		{
			key: 'institutions',
			label: t('institution.institutions'),
			icon: 'Institutes',
			route: 'institutions',
			isShown: features.institutions && can('manageInstitutions'),
		},
		{
			key: 'payments',
			label: t('common.payments'),
			icon: 'Payment',
			route: 'payments',
			isShown: features.payments && can('manageSubscriptions'),
		},
		{
			key: 'settings',
			label: t('navigation.settings'),
			icon: 'Settings',
			items: [
				['context', t('context.context')],
				['website', t('manager.website')],
				['workflow', t('manager.workflow')],
				['distribution', t('manager.distribution')],
				['access', t('navigation.access')],
			].map(([page, label]) => ({
				key: `settings.${page}`,
				label,
				route: `settings.${page}`,
				isShown: page === 'access' ? can('manageUsers') : canConfigure,
			})),
		},
		{
			key: 'content',
			label: t('navigation.content'),
			icon: 'Content',
			items: [
				{
					key: 'comments',
					label: t('manager.userComment.comments'),
					route: 'comments',
					isShown: features.comments && can('moderateComments'),
				},
				{
					key: 'issues',
					label: t('editor.navigation.issues'),
					route: 'issues',
					isShown: can('manageIssues'),
				},
			],
		},
		{
			key: 'statistics',
			label: t('navigation.tools.statistics'),
			icon: 'Statistics',
			items: [
				['publications', t('common.publications')],
				['issues', t('editor.navigation.issues')],
				['context', t('context.context')],
				['editorial', t('stats.editorialActivity')],
				['users', t('manager.users')],
				['counter', t('manager.statistics.counterR5')],
				['reports', t('manager.statistics.reports')],
			].map(([page, label]) => ({
				key: `statistics.${page}`,
				label,
				route: `statistics.${page}`,
				isShown:
					page === 'counter'
						? can('viewCounterReports')
						: can('viewStatistics') ||
							// There is a report about the subscriptions.
							(page === 'reports' && can('manageSubscriptions')),
			})),
		},
		{
			key: 'tools',
			label: t('navigation.tools'),
			icon: 'Tools',
			route: 'tools',
			isShown: can('importExport'),
		},
		{
			key: 'admin',
			label: t('navigation.admin'),
			icon: 'NavAdmin',
			link: `${user.site.url}/index/admin`,
			isShown: user.isSiteAdmin,
		},
	]);
}

/** Leaves out what is not clearly allowed, and groups of which nothing is left. `isGroup` stays: its entries come. */
function prune(items) {
	return items.flatMap(({isShown, isGroup, items: children, ...item}) => {
		if (!children) {
			return isShown ? [item] : [];
		}

		const shown = prune(children);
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
