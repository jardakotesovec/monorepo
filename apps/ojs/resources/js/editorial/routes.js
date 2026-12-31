import {useLocalize} from '@/composables/useLocalize';
import {doiRoutes} from '~core/editorial/doiRoutes.js';
import {managementRoutes} from '~core/editorial/managementRoutes.js';
import {workRoutes} from '~core/editorial/routes.js';
import {statisticsRoutes} from '~core/editorial/statisticsRoutes.js';

const {tk} = useLocalize();

/**
 * The pages of the editorial interface, below the address of the journal. Those that
 * other applications have too are in the core, also those of the administration.
 * Every page is loaded when it is first opened.
 *
 * `meta.title` is the key of the message for the title of the window. With
 * `meta.requires`, any of `{permission, role, siteAdmin, feature, reviews}`, others are told
 * that the page is not for them; what they may read and do is up to the API.
 */
export const routes = [
	...workRoutes,
	...managementRoutes,
	...doiRoutes,
	...statisticsRoutes,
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
		path: '/payments',
		name: 'payments',
		component: () => import('@/pages/payments/PaymentsPage.vue'),
		meta: {
			title: tk('manager.subscriptions'),
			requires: {permission: 'manageSubscriptions'},
		},
	},
];
