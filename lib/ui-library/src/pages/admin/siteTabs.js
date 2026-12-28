import AnnouncementManager from '@/managers/AnnouncementManager/AnnouncementManager.vue';
import AnnouncementTypeManager from '@/managers/AnnouncementTypeManager/AnnouncementTypeManager.vue';
import CustomBlockManager from '@/managers/CustomBlockManager/CustomBlockManager.vue';
import {CUSTOM_BLOCK_FORM} from '@/managers/CustomBlockManager/customBlockForm.js';
import HighlightManager from '@/managers/HighlightManager/HighlightManager.vue';
import NavigationMenuManager from '@/managers/NavigationMenuManager/NavigationMenuManager.vue';
import PluginManager from '@/managers/PluginManager/PluginManager.vue';
import SiteLanguageManager from '@/managers/SiteLanguageManager/SiteLanguageManager.vue';
import {t} from '@/utils/i18n';
import {toOrcidRequest} from '../settings/access/accessForms.js';
import {formTab} from '../settings/settingsFormTab.js';
import ThemeSettings from '../settings/website/ThemeSettings.vue';
import {addAnnouncementFields} from '../settings/website/websiteForms.js';
import {addSiteAppearanceFields} from './addSiteAppearanceFields.js';
import {
	addBulkEmailFields,
	addSecurityFields,
	addSiteFields,
	addSiteInformationFields,
	addSiteOrcidFields,
	addSiteStatisticsFields,
	toSiteRequest,
} from './siteForms.js';

/**
 * The tabs of the site settings
 *
 * The address of a site with a single journal leads to it, so what is about the
 * pages of the site is left out.
 *
 * @param {Object} options
 * @param {Array} options.journals - All journals
 * @param {string} options.hostedContextsUrl
 * @param {string} options.siteApiUrl
 */
export function getSiteTabs({journals, hostedContextsUrl, siteApiUrl}) {
	const hasPages = journals.length !== 1 || !journals[0].isEnabled;
	const form = (id, label, props) =>
		formTab(id, label, {path: siteApiUrl, ...props});

	return [
		{
			id: 'setup',
			label: t('admin.siteSetup'),
			tabs: [
				hasPages &&
					form('settings', t('admin.settings'), {
						id: 'site',
						addFields: (fields, site) => addSiteFields(fields, site, journals),
						toRequest: toSiteRequest,
					}),
				form('security', t('admin.security'), {
					id: 'siteSecurity',
					addFields: addSecurityFields,
				}),
				hasPages &&
					form('info', t('manager.setup.information'), {
						id: 'siteInformation',
						addFields: addSiteInformationFields,
					}),
				{
					id: 'languages',
					label: t('common.languages'),
					component: SiteLanguageManager,
				},
				hasPages && {
					id: 'nav',
					label: t('manager.navigationMenus'),
					component: NavigationMenuManager,
				},
				hasPages && {
					id: 'highlights',
					label: t('common.highlights'),
					component: HighlightManager,
				},
				hasPages && {
					id: 'customBlocks',
					label: t('plugins.generic.customBlockManager.customBlocks'),
					component: CustomBlockManager,
				},
				form('bulkEmails', t('admin.settings.enableBulkEmails.label'), {
					id: 'siteBulkEmails',
					addFields: (fields) =>
						addBulkEmailFields(fields, journals, hostedContextsUrl),
				}),
				form('statistics', t('manager.setup.statistics'), {
					id: 'siteStatistics',
					addFields: addSiteStatisticsFields,
				}),
				form('orcidSiteSettings', t('orcid.displayName'), {
					id: 'siteOrcid',
					addFields: addSiteOrcidFields,
					toRequest: toOrcidRequest,
				}),
			].filter(Boolean),
		},
		hasPages && {
			id: 'appearance',
			label: t('manager.website.appearance'),
			tabs: [
				{
					id: 'theme',
					label: t('manager.setup.theme'),
					component: ThemeSettings,
				},
				form('appearance-setup', t('navigation.setup'), {
					id: 'siteAppearance',
					addFields: addSiteAppearanceFields,
					// Its sidebar can have them.
					dependsOn: CUSTOM_BLOCK_FORM,
				}),
			],
		},
		hasPages && {
			id: 'announcements',
			label: t('announcement.announcements'),
			tabs: [
				form('announcement-settings', t('admin.settings'), {
					id: 'siteAnnouncements',
					addFields: addAnnouncementFields,
				}),
				{
					id: 'announcement-items',
					label: t('announcement.announcements'),
					component: AnnouncementManager,
				},
				{
					id: 'announcement-types',
					label: t('manager.announcementTypes'),
					component: AnnouncementTypeManager,
				},
			],
		},
		{
			id: 'plugins',
			label: t('common.plugins'),
			tabs: [
				{
					id: 'installedPlugins',
					label: t('manager.plugins.installed'),
					component: PluginManager,
				},
			],
		},
	].filter(Boolean);
}
