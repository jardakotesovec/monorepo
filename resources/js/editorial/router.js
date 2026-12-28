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
 * The pages of the editorial interface, below the address of the journal.
 * Those of the administration are in siteRoutes.js.
 * Every page is loaded when it is first opened.
 *
 * `meta.title` is the key of the message for the title of the window. With
 * `meta.requires`, any of `{permission, role, siteAdmin, feature}`, others are told
 * that the page is not for them; what they may read and do is up to the API.
 */
export const routes = [
	{
		path: '/dashboard',
		name: 'start',
		// For whoever has no list, e.g. readers
		component: NoAccessPage,
		beforeEnter: ({query}) => getStartRoute(useSessionStore(), query) ?? true,
	},
	...dashboardRoutes,
	{
		path: '/management/settings/context',
		name: 'settings.context',
		component: () => import('@/pages/settings/ContextSettingsPage.vue'),
		meta: {
			title: tk('manager.setup'),
			requires: {permission: 'manageSettings'},
		},
	},
	{
		path: '/management/settings/website',
		name: 'settings.website',
		component: () => import('@/pages/settings/WebsiteSettingsPage.vue'),
		meta: {
			title: tk('manager.website.title'),
			requires: {permission: 'manageSettings'},
		},
	},
	{
		path: '/management/settings/announcements',
		name: 'announcements',
		component: () => import('@/pages/announcements/AnnouncementsPage.vue'),
		meta: {
			title: tk('manager.announcements'),
			requires: {permission: 'manageAnnouncements'},
		},
	},
	{
		path: '/management/settings/institutions',
		name: 'institutions',
		component: () => import('@/pages/institutions/InstitutionsPage.vue'),
		meta: {
			title: tk('institution.institutions'),
			requires: {permission: 'manageInstitutions'},
		},
	},
	{
		path: '/management/settings/workflow',
		name: 'settings.workflow',
		component: () => import('@/pages/settings/WorkflowSettingsPage.vue'),
		meta: {
			title: tk('manager.workflow.title'),
			requires: {permission: 'manageSettings'},
		},
	},
	{
		path: '/management/settings/manageEmails',
		name: 'settings.workflow.emails',
		component: () => import('@/pages/manageEmails/ManageEmailsPage.vue'),
		meta: {
			title: tk('manager.manageEmails'),
			requires: {permission: 'manageSettings'},
		},
	},
	{
		path: '/management/settings/distribution',
		name: 'settings.distribution',
		component: () => import('@/pages/settings/DistributionSettingsPage.vue'),
		meta: {
			title: tk('manager.distribution.title'),
			requires: {permission: 'manageSettings'},
		},
	},
	{
		path: '/management/settings/userComments',
		name: 'comments',
		component: () => import('@/pages/userComments/UserCommentsPage.vue'),
		meta: {
			width: 'full',
			title: tk('manager.userComment.comments'),
			requires: {permission: 'moderateComments', feature: 'comments'},
		},
	},
	{
		path: '/management/settings/access',
		name: 'settings.access',
		component: () => import('@/pages/settings/AccessSettingsPage.vue'),
		meta: {
			title: tk('navigation.access'),
			requires: {permission: 'manageUsers'},
		},
	},
	{
		path: '/management/settings/access/invite',
		name: 'settings.access.invite',
		component: () => import('@/pages/userInvitation/UserInvitationPage.vue'),
		meta: {
			width: 'full',
			title: tk('invitation.wizard.pageTitle'),
			requires: {permission: 'manageUsers'},
		},
	},
	{
		path: '/management/settings/access/invitations/:invitationId(\\d+)',
		name: 'settings.access.editInvitation',
		component: () => import('@/pages/userInvitation/UserInvitationPage.vue'),
		props: true,
		meta: {
			width: 'full',
			title: tk('userInvitation.edit.title'),
			requires: {permission: 'manageUsers'},
		},
	},
	{
		path: '/management/settings/user/:userId(\\d+)',
		name: 'settings.access.user',
		component: () => import('@/pages/userInvitation/UserInvitationPage.vue'),
		props: true,
		meta: {
			width: 'full',
			title: tk('grid.user.edit'),
			requires: {permission: 'manageUsers'},
		},
	},
	{
		path: '/management/settings/wizard',
		name: 'journalWizard',
		component: () => import('@/pages/admin/JournalWizardPage.vue'),
		meta: {title: tk('manager.settings.wizard'), requires: {siteAdmin: true}},
	},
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
	{
		path: '/manageIssues',
		name: 'issues',
		component: () => import('@/pages/issues/IssuesPage.vue'),
		meta: {
			title: tk('editor.navigation.issues'),
			requires: {permission: 'manageIssues'},
		},
	},
	{
		path: '/dois',
		name: 'dois',
		component: () => import('@/pages/dois/DoisPage.vue'),
		meta: {
			title: tk('doi.manager.displayName'),
			requires: {permission: 'manageDois', feature: 'dois'},
		},
	},
	{
		path: '/stats/publications',
		name: 'statistics.publications',
		component: () => import('@/pages/statistics/PublicationStatisticsPage.vue'),
		meta: {
			width: 'wide',
			title: tk('common.publications'),
			requires: {permission: 'viewStatistics'},
		},
	},
	{
		path: '/stats/issues',
		name: 'statistics.issues',
		component: () => import('@/pages/statistics/IssueStatisticsPage.vue'),
		meta: {
			width: 'wide',
			title: tk('editor.navigation.issues'),
			requires: {permission: 'viewStatistics'},
		},
	},
	{
		path: '/stats/context',
		name: 'statistics.context',
		component: () => import('@/pages/statistics/JournalStatisticsPage.vue'),
		meta: {
			width: 'wide',
			title: tk('context.context'),
			requires: {permission: 'viewStatistics'},
		},
	},
	{
		path: '/stats/editorial',
		name: 'statistics.editorial',
		component: () => import('@/pages/statistics/EditorialStatisticsPage.vue'),
		meta: {
			title: tk('stats.editorialActivity'),
			requires: {permission: 'viewStatistics'},
		},
	},
	{
		path: '/stats/users',
		name: 'statistics.users',
		component: () => import('@/pages/statistics/UserStatisticsPage.vue'),
		meta: {
			title: tk('stats.userStatistics'),
			requires: {permission: 'viewStatistics'},
		},
	},
	{
		path: '/stats/counterR5',
		name: 'statistics.counter',
		component: () => import('@/pages/statistics/CounterReportsPage.vue'),
		meta: {
			width: 'full',
			title: tk('manager.statistics.counterR5Reports'),
			requires: {permission: 'viewCounterReports'},
		},
	},
	{
		path: '/stats/reports',
		name: 'statistics.reports',
		component: () => import('@/pages/statistics/ReportsPage.vue'),
		meta: {
			title: tk('manager.statistics.reports'),
			// There is a report about the subscriptions.
			requires: {permission: ['viewStatistics', 'manageSubscriptions']},
		},
	},
	{
		// Until 3.6 the addresses in the menu had the name of the page twice.
		path: '/stats/:page(publications|issues|context|editorial|users|counterR5|reports)/:rest(.+)',
		redirect: ({params}) => ({path: `/stats/${params.page}`, query: {}}),
	},
	{
		path: '/payments',
		name: 'payments',
		component: () => import('@/pages/payments/PaymentsPage.vue'),
		meta: {
			title: tk('manager.subscriptions'),
			requires: {permission: 'manageSubscriptions'},
		},
	},
	{
		path: '/management/tools',
		name: 'tools',
		component: () => import('@/pages/tools/ToolsPage.vue'),
		meta: {
			title: tk('navigation.tools'),
			requires: {permission: 'importExport'},
		},
	},
	{
		path: '/management/importexport/plugin/:tool',
		name: 'tool',
		component: () => import('@/pages/tools/ToolPage.vue'),
		props: ({params}) => ({name: params.tool}),
		meta: {
			title: tk('navigation.tools.importExport'),
			requires: {permission: 'importExport'},
		},
	},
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
