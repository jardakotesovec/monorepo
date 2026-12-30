import LanguageManager from '@/managers/LanguageManager/LanguageManager.vue';
import PluginManager from '@/managers/PluginManager/PluginManager.vue';
import {t} from '@/utils/i18n';
import {addSearchIndexingFields} from '../settings/distribution/distributionForms.js';
import {formTab} from '../settings/settingsFormTab.js';
import UsersTab from '../settings/access/UsersTab.vue';
import ThemeSettings from '../settings/website/ThemeSettings.vue';
import ContextTab from './ContextTab.vue';
import RestrictBulkEmails from './RestrictBulkEmails.vue';

/**
 * @param {Object} options
 * @param {Object} options.context - From the API, `contexts/{path}`
 */
export function getWizardTabs({context}) {
	return [
		{
			id: 'setup',
			label: t('manager.setup'),
			tabs: [
				{
					id: 'context',
					label: t('context.context'),
					component: ContextTab,
					props: {context},
				},
				{
					id: 'appearance',
					label: t('manager.website.appearance'),
					component: ThemeSettings,
				},
				{
					id: 'languages',
					label: t('common.languages'),
					component: LanguageManager,
				},
				formTab('indexing', t('manager.setup.searchEngineIndexing'), {
					id: 'searchIndexing',
					group: 'indexing',
					addFields: addSearchIndexingFields,
				}),
				{
					id: 'restrictBulkEmails',
					label: t('admin.settings.restrictBulkEmails'),
					component: RestrictBulkEmails,
				},
			],
		},
		{
			id: 'plugins',
			label: t('common.plugins'),
			tabs: [
				{
					id: 'installed',
					label: t('manager.plugins.installed'),
					component: PluginManager,
				},
			],
		},
		{id: 'users', label: t('manager.users'), component: UsersTab},
	];
}
