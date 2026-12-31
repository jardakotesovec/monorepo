import {upgradeQuery} from '@/pages/dashboard/dashboardAddress';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {getSubmissionLists} from './menu.js';

const {tk} = useLocalize();

/**
 * The three lists of submissions, `/dashboard/{list}`, and the addresses that
 * led to submissions earlier and are in emails and bookmarks.
 *
 * `meta.requires` is the permission or the role without which the page has nothing to show.
 */
const lists = [
	{
		list: 'editorial',
		title: tk('navigation.dashboards'),
		requires: {permission: 'useEditorialTools'},
	},
	{
		list: 'reviewAssignments',
		title: tk('navigation.reviewAssignments'),
		requires: {role: 'reviewer', reviews: true},
	},
	{
		list: 'mySubmissions',
		title: tk('navigation.mySubmissions'),
		requires: {role: 'author'},
	},
];

/** The names and numbers of the stages in old addresses. */
const Stages = {
	submission: 'submission',
	internalReview: 'internalReview',
	externalReview: 'review',
	editorial: 'copyediting',
	production: 'production',
	1: 'submission',
	2: 'internalReview',
	3: 'review',
	4: 'copyediting',
	5: 'production',
};

/** An old address of the workflow can name a stage. */
const toStage = (to) => {
	const stage = Stages[to.params.stage] ?? Stages[to.params.op];
	return toSubmission('editorial')({
		...to,
		query: {...(stage && {workflowMenuKey: `workflow_${stage}`}), ...to.query},
	});
};

/** The panel with the submission over the list. */
const toSubmission = (list) => (to) => ({
	name: `dashboard.${list}`,
	query: {
		workflowSubmissionId: to.params.submissionId ?? to.query.submissionId,
		...(to.query.workflowMenuKey && {
			workflowMenuKey: to.query.workflowMenuKey,
		}),
	},
});

/** Emails to everybody who takes part name the page of the editors. Authors have their own. */
function isOfAuthor({name, query}) {
	if (name !== 'dashboard.editorial' || !query.workflowSubmissionId) {
		return false;
	}
	const {can, hasRole} = useSessionStore();
	return !can('useEditorialTools') && hasRole('author');
}

export const dashboardRoutes = [
	...lists.map(({list, title, requires}) => ({
		path: `/dashboard/${list}`,
		name: `dashboard.${list}`,
		component: () => import('@/pages/dashboard/DashboardPage.vue'),
		props: {list},
		meta: {title, requires, width: 'full'},
		beforeEnter: (to) => {
			const query = upgradeQuery(to.query);
			const name = isOfAuthor(to) ? 'dashboard.mySubmissions' : to.name;
			return query || name !== to.name
				? {name, query: query ?? to.query, replace: true}
				: true;
		},
	})),
	{path: '/submissions', redirect: {name: 'start', query: {}}},
	{
		path: '/workflow/:op(access|index|submission|internalReview|externalReview|editorial|production)/:submissionId(\\d+)/:stage?',
		redirect: toStage,
	},
	{
		path: '/authorDashboard/submission/:submissionId(\\d+)',
		// Editors who do not write have no such list. They come to the same submission in theirs.
		redirect: (to) => {
			const {can, hasRole} = useSessionStore();
			const isEditor = can('useEditorialTools') && !hasRole('author');
			return toSubmission(isEditor ? 'editorial' : 'mySubmissions')(to);
		},
	},
];

/**
 * Where somebody begins who gives no page: with the list in which there is work
 * to do. A submission in the address is opened over it.
 */
export function getStartRoute(session, {workflowSubmissionId} = {}) {
	const [list] = getSubmissionLists(session);
	// The list of reviews opens reviews and no submissions.
	const isOpened = workflowSubmissionId && list !== 'reviewAssignments';

	return list
		? {
				name: `dashboard.${list}`,
				query: isOpened ? {workflowSubmissionId} : {},
			}
		: null;
}
