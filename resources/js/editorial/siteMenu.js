import {t} from '@/utils/i18n';

/** The menu of the administration, with `route` names of siteRoutes.js. */
export function getSiteMenuItems() {
	return [
		{
			key: 'admin',
			label: t('navigation.admin'),
			icon: 'NavAdmin',
			route: 'admin',
		},
		{
			key: 'contexts',
			label: t('admin.hostedContexts'),
			icon: 'Sitemap',
			route: 'contexts',
		},
		{
			key: 'siteSettings',
			label: t('admin.siteSettings'),
			icon: 'Settings',
			route: 'siteSettings',
		},
		{
			key: 'systemInfo',
			label: t('admin.systemInformation'),
			icon: 'Desktop',
			route: 'systemInfo',
		},
		{
			key: 'jobs',
			label: t('navigation.tools.jobs'),
			icon: 'InProgress',
			route: 'jobs',
		},
		{
			key: 'failedJobs',
			label: t('navigation.tools.jobs.failed'),
			icon: 'Error',
			route: 'failedJobs',
		},
	];
}
