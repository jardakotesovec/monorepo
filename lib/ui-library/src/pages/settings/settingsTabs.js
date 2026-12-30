import {app} from '@/app/app.js';
import {t} from '@/utils/i18n';
import {formTab} from './settingsFormTab.js';

/**
 * The tabs of a page of settings, which `app.settingsTabs` chooses: names of those that are
 * in the library, or `{id, labelKey}` with a `component` or with a `form` as formTab() takes it.
 *
 * @param {string} page
 * @param {Object} known - Functions by name that return a tab for SettingsTabs, or nothing if it is not shown now
 */
export function getSettingsTabs(page, known) {
	return app.settingsTabs[page]
		.map((tab) => {
			if (typeof tab !== 'string') {
				return toTab(tab);
			}
			if (!known[tab]) {
				throw new Error(`There is no tab "${tab}" on the page "${page}".`);
			}
			return known[tab]();
		})
		.filter(Boolean);
}

function toTab({labelKey, form, ...tab}) {
	const label = t(labelKey);
	return form ? formTab(tab.id, label, form) : {...tab, label};
}
