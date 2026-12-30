import {useLocalize} from '@/composables/useLocalize';
import NotFoundPage from './NotFoundPage.vue';

const {tk} = useLocalize();

/** The pages of the administration, which belongs to the site: "index/admin/…" */
export const siteRoutes = [
	{
		path: '/admin',
		name: 'admin',
		component: () => import('@/pages/admin/AdminPage.vue'),
		meta: {title: tk('navigation.admin')},
	},
	// Old links lead to it, too.
	{path: '/admin/index', redirect: {name: 'admin'}},
	// Was a page of its own. Now the password is asked for where it is needed.
	{path: '/admin/confirmAccess', redirect: {name: 'admin', query: {}}},
	{
		path: '/admin/contexts',
		name: 'contexts',
		component: () => import('@/pages/admin/HostedContextsPage.vue'),
		meta: {title: tk('admin.hostedContexts')},
	},
	{
		path: '/admin/settings',
		name: 'siteSettings',
		component: () => import('@/pages/admin/SiteSettingsPage.vue'),
		meta: {title: tk('admin.siteSettings')},
	},
	{
		path: '/admin/systemInfo',
		name: 'systemInfo',
		component: () => import('@/pages/admin/SystemInformationPage.vue'),
		meta: {title: tk('admin.systemInformation')},
	},
	{
		path: '/admin/jobs',
		name: 'jobs',
		component: () => import('@/pages/admin/JobsPage.vue'),
		meta: {title: tk('navigation.tools.jobs')},
	},
	{
		path: '/admin/failedJobs',
		name: 'failedJobs',
		component: () => import('@/pages/admin/FailedJobsPage.vue'),
		meta: {title: tk('navigation.tools.jobs.failed')},
	},
	{
		path: '/admin/failedJobDetails/:jobId(\\d+)',
		name: 'failedJobs.details',
		component: () => import('@/pages/admin/FailedJobDetailsPage.vue'),
		props: true,
		meta: {title: tk('navigation.tools.jobs.failed.details')},
	},
	{
		path: '/:path(.*)*',
		name: 'notFound',
		component: NotFoundPage,
		meta: {title: tk('api.404.endpointNotFound')},
	},
];
