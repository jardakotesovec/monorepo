import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';

/**
 * The tabs of a page of settings
 *
 * Plugins add one with
 * `storeExtend('settingsPage_workflow', ({store}) => store.extender.extendFn('getTabs', (tabs) => [...tabs, {…}]))`.
 */
export const useSettingsPageStore = defineComponentStore(
	'settingsPage',
	({getTabs}) => {
		const extender = useExtender();
		const fns = extender.addFns({getTabs});
		const tabs = computed(() => fns.getTabs());

		return {tabs, extender};
	},
);
