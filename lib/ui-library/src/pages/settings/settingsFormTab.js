import SettingsForm from './SettingsForm.vue';

/**
 * A tab with one form
 *
 * @param {string} id - Of the tab
 * @param {string} label
 * @param {Object} form - The props of SettingsForm
 */
export function formTab(id, label, form) {
	return {id, label, component: SettingsForm, props: {id, ...form}};
}
