import {t} from '@/utils/i18n';
import CategoryManager from '@/managers/CategoryManager/CategoryManager.vue';
import {formTab} from '../settingsFormTab.js';
import {getSettingsTabs} from '../settingsTabs.js';
import {addContactFields, addMastheadFields} from './contextForms.js';

const tabs = {
	masthead: () =>
		formTab('masthead', t('manager.setup.masthead'), {
			group: 'masthead',
			addFields: addMastheadFields,
		}),
	contact: () =>
		formTab('contact', t('about.contact'), {
			group: 'contact',
			addFields: addContactFields,
		}),
	categories: () => ({
		id: 'categories',
		label: t('grid.category.categories'),
		component: CategoryManager,
	}),
};

export const getContextTabs = () => getSettingsTabs('context', tabs);
