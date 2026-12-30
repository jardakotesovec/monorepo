import {useLocalize} from '@/composables/useLocalize';

const {tk} = useLocalize();

/** Settings, users, emails and tools, and what is on the website. The tabs of the settings are in `app.settingsTabs`. */
export const managementRoutes = [
	{path: '/management/settings', redirect: '/management/settings/context'},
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
		path: '/management/settings/access',
		name: 'settings.access',
		component: () => import('@/pages/settings/AccessSettingsPage.vue'),
		meta: {
			title: tk('navigation.access'),
			requires: {permission: 'manageUsers'},
		},
	},
	{
		path: '/management/settings/wizard',
		name: 'contextWizard',
		component: () => import('@/pages/admin/ContextWizardPage.vue'),
		meta: {title: tk('manager.settings.wizard'), requires: {siteAdmin: true}},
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
	// Until 3.6 each tab of the tools had a page of its own, and each tool the name of its class.
	{
		path: '/management/:old(importexport|tools/importexport)',
		redirect: {path: '/management/tools', query: {}, hash: '#importexport'},
	},
	{
		path: '/management/importexport/plugin/:old(\\w+Plugin)',
		redirect: {path: '/management/tools', query: {}, hash: '#importexport'},
	},
	{
		path: '/management/:old(permissions|tools/permissions)',
		redirect: {path: '/management/tools', query: {}, hash: '#permissions'},
	},
];
