<template>
	<SettingsPage
		name="context"
		:title="t('manager.setup')"
		:get-tabs="getTabs"
	/>
</template>

<script setup>
import CategoryManager from '@/managers/CategoryManager/CategoryManager.vue';
import SectionManager from '@/managers/SectionManager/SectionManager.vue';
import {useLocalize} from '@/composables/useLocalize';
import SettingsPage from './SettingsPage.vue';
import {formTab} from './settingsFormTab.js';
import {addContactFields, addMastheadFields} from './context/contextForms.js';

const {t} = useLocalize();

function getTabs() {
	return [
		formTab('masthead', t('manager.setup.masthead'), {
			group: 'masthead',
			addFields: addMastheadFields,
		}),
		formTab('contact', t('about.contact'), {
			group: 'contact',
			addFields: addContactFields,
		}),
		{
			id: 'sections',
			label: t('section.sections'),
			component: SectionManager,
		},
		{
			id: 'categories',
			label: t('grid.category.categories'),
			component: CategoryManager,
		},
	];
}
</script>
