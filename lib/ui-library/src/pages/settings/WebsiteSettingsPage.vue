<template>
	<SettingsPage
		name="website"
		:title="t('manager.website.title')"
		:get-tabs="getTabs"
	/>
</template>

<script setup>
import CustomBlockManager from '@/managers/CustomBlockManager/CustomBlockManager.vue';
import {CUSTOM_BLOCK_FORM} from '@/managers/CustomBlockManager/customBlockForm.js';
import HighlightManager from '@/managers/HighlightManager/HighlightManager.vue';
import LanguageManager from '@/managers/LanguageManager/LanguageManager.vue';
import NavigationMenuManager from '@/managers/NavigationMenuManager/NavigationMenuManager.vue';
import PluginManager from '@/managers/PluginManager/PluginManager.vue';
import {useLocalize} from '@/composables/useLocalize';
import SettingsPage from './SettingsPage.vue';
import {formTab} from './settingsFormTab.js';
import ThemeSettings from './website/ThemeSettings.vue';
import {addDateFields} from './website/addDateFields.js';
import {
	addAdvancedFields,
	addAnnouncementFields,
	addAppearanceFields,
	addCommentFields,
	addEditorialMastheadFields,
	addInformationFields,
	addListFields,
	addPrivacyFields,
} from './website/websiteForms.js';

const {t} = useLocalize();

function getTabs() {
	return [
		{
			id: 'appearance',
			label: t('manager.website.appearance'),
			tabs: [
				{
					id: 'theme',
					label: t('manager.setup.theme'),
					component: ThemeSettings,
				},
				formTab('appearance-setup', t('navigation.setup'), {
					group: 'appearance',
					addFields: addAppearanceFields,
					// Its sidebar can have them.
					dependsOn: CUSTOM_BLOCK_FORM,
				}),
				formTab('appearance-masthead', t('common.editorialMasthead'), {
					group: 'editorialMasthead',
					addFields: addEditorialMastheadFields,
				}),
				formTab('advanced', t('manager.setup.advanced'), {
					group: 'appearance',
					addFields: addAdvancedFields,
				}),
			],
		},
		{
			id: 'setup',
			label: t('navigation.setup'),
			tabs: [
				formTab('information', t('manager.website.information'), {
					group: 'information',
					addFields: addInformationFields,
				}),
				{
					id: 'languages',
					label: t('common.languages'),
					component: LanguageManager,
				},
				{
					id: 'navigationMenus',
					label: t('manager.navigationMenus'),
					component: NavigationMenuManager,
				},
				formTab('announcements', t('manager.setup.announcements'), {
					group: 'announcements',
					addFields: addAnnouncementFields,
				}),
				{
					id: 'highlights',
					label: t('common.highlights'),
					component: HighlightManager,
				},
				{
					id: 'customBlocks',
					label: t('plugins.generic.customBlockManager.customBlocks'),
					component: CustomBlockManager,
				},
				formTab('lists', t('manager.setup.lists'), {
					group: 'lists',
					addFields: addListFields,
				}),
				formTab('privacy', t('manager.setup.privacyStatement'), {
					group: 'privacy',
					addFields: addPrivacyFields,
				}),
				formTab('dateTime', t('manager.setup.dateTime'), {
					group: 'dates',
					addFields: addDateFields,
				}),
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
		{
			id: 'content',
			label: t('navigation.content'),
			tabs: [
				formTab('publicComments', t('manager.userComment.comments'), {
					group: 'comments',
					addFields: addCommentFields,
				}),
			],
		},
	];
}
</script>
