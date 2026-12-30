import {createRouter, createWebHistory} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {dashboardRoutes, getStartRoute} from './dashboardRoutes.js';
import NoAccessPage from './NoAccessPage.vue';
import NotFoundPage from './NotFoundPage.vue';

const {tk} = useLocalize();

/** A draft is named in the query, `/submission?id=5`. Without one a new submission begins. */
const toSubmissionId = ({query}) => ({submissionId: Number(query.id)});
const requireSubmissionId = ({query}) =>
	/^\d+$/.test(query.id) || {name: 'submission.start', replace: true};

/**
 * The pages that every application has: the lists, a submission on its way, and the
 * own profile. An application puts them into its own list of routes.
 */
export const workRoutes = [
	{
		path: '/dashboard',
		name: 'start',
		// For whoever has no list, e.g. readers
		component: NoAccessPage,
		beforeEnter: ({query}) => getStartRoute(useSessionStore(), query) ?? true,
	},
	...dashboardRoutes,
	{
		path: '/submission/start',
		name: 'submission.start',
		component: () => import('@/pages/submission/SubmissionStartPage.vue'),
		meta: {title: tk('submission.wizard.title')},
	},
	{
		path: '/submission',
		name: 'submission',
		component: () => import('@/pages/submission/SubmissionWizardPage.vue'),
		props: toSubmissionId,
		meta: {title: tk('submission.wizard.title')},
		beforeEnter: requireSubmissionId,
	},
	{
		// Emails and bookmarks from before 3.4
		path: '/submission/wizard/:step?',
		redirect: ({query: {submissionId: id}}) => ({
			name: id ? 'submission' : 'submission.start',
			params: {},
			query: {id},
		}),
	},
	{
		path: '/submission/saved',
		name: 'submission.saved',
		component: () => import('@/pages/submission/SubmissionSavedPage.vue'),
		props: toSubmissionId,
		meta: {title: tk('submission.wizard.saved')},
		beforeEnter: requireSubmissionId,
	},
	{
		path: '/submission/cancelled',
		name: 'submission.cancelled',
		component: () => import('@/pages/submission/SubmissionCancelledPage.vue'),
		meta: {title: tk('submission.wizard.submissionCancelled')},
	},
	{
		path: '/reviewer/submission/:submissionId(\\d+)',
		name: 'review',
		component: () =>
			import('@/pages/reviewerSubmission/ReviewerSubmissionPage.vue'),
		props: ({params, query}) => ({
			...params,
			reviewId: query.reviewId,
			step: Number(query.step) || null,
		}),
		meta: {title: tk('submission.review'), requires: {role: 'reviewer'}},
	},
	{
		path: '/decision/record/:submissionId(\\d+)',
		name: 'decision',
		component: () => import('@/pages/decision/DecisionPage.vue'),
		props: ({params, query}) => ({
			submissionId: Number(params.submissionId),
			decisionType: query.decision,
			reviewRoundId: Number(query.reviewRoundId) || null,
			ret: query.ret,
		}),
		meta: {
			width: 'wide',
			title: tk('editor.submission.decision'),
			requires: {permission: 'useEditorialTools'},
		},
		beforeEnter: ({query}) =>
			typeof query.decision === 'string' || {name: 'dashboard.editorial'},
	},
	{
		path: '/user/profile',
		name: 'profile',
		component: () => import('@/pages/profile/ProfilePage.vue'),
		meta: {title: tk('user.profile')},
	},
	// Version 3 also knew the first page of a part by this name.
	{path: '/:page/index', redirect: ({params}) => `/${params.page}`},
	{
		path: '/:path(.*)*',
		name: 'notFound',
		component: NotFoundPage,
		meta: {title: tk('api.404.endpointNotFound')},
	},
];

export function createEditorialRouter(baseUrl, routes) {
	return createRouter({
		history: createWebHistory(new URL(baseUrl).pathname),
		routes,
		scrollBehavior: (to, from, saved) => saved ?? {top: 0},
	});
}
