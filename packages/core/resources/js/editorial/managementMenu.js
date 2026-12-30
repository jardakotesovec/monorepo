import {t} from '@/utils/i18n';

/**
 * The entries and groups of the main menu for the pages of managementRoutes.js and
 * statisticsRoutes.js. An application puts them into its getMenuItems(), which gives
 * them its arguments.
 */

export const getAnnouncementsItem = ({user, can}) => ({
	key: 'announcements',
	label: t('announcement.announcements'),
	icon: 'Announcements',
	route: 'announcements',
	isShown: user.context.features.announcements && can('manageAnnouncements'),
});

export const getDoisItem = ({user, can}) => ({
	key: 'dois',
	label: t('doi.manager.displayName'),
	icon: 'NavDoi',
	route: 'dois',
	isShown: user.context.features.dois && can('manageDois'),
});

export const getInstitutionsItem = ({user, can}) => ({
	key: 'institutions',
	label: t('institution.institutions'),
	icon: 'Institutes',
	route: 'institutions',
	isShown: user.context.features.institutions && can('manageInstitutions'),
});

export const getSettingsGroup = ({can}) => ({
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
		isShown: can(page === 'access' ? 'manageUsers' : 'manageSettings'),
	})),
});

/** @param {Array} items - What an application has besides: entries for its own pages */
export const getContentGroup = ({user, can}, items = []) => ({
	key: 'content',
	label: t('navigation.content'),
	icon: 'Content',
	items: [
		{
			key: 'comments',
			label: t('manager.userComment.comments'),
			route: 'comments',
			isShown: user.context.features.comments && can('moderateComments'),
		},
		...items,
	],
});

/** @param {Array} pages - What else an application counts than its works: `[page, label]` for a route "statistics.{page}" */
export const getStatisticsGroup = ({can}, pages = []) => ({
	key: 'statistics',
	label: t('navigation.tools.statistics'),
	icon: 'Statistics',
	items: [
		['publications', t('common.publications')],
		...pages,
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
});

export const getToolsItem = ({can}) => ({
	key: 'tools',
	label: t('navigation.tools'),
	icon: 'Tools',
	route: 'tools',
	isShown: can('importExport'),
});

export const getAdministrationItem = ({user}) => ({
	key: 'admin',
	label: t('navigation.admin'),
	icon: 'NavAdmin',
	link: `${user.site.url}/index/admin`,
	isShown: user.isSiteAdmin,
});
