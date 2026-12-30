import {useLocalize} from '@/composables/useLocalize';

const {tk} = useLocalize();

/** The statistics that every application has */
export const statisticsRoutes = [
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
		path: '/stats/context',
		name: 'statistics.context',
		component: () => import('@/pages/statistics/ContextStatisticsPage.vue'),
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
];
