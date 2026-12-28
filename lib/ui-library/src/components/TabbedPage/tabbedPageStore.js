import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';

/**
 * The tabs of a page with lists
 *
 * Plugins add one with
 * `storeExtend('tabbedPage_payments', ({store}) => store.extender.extendFn('getTabs', (tabs) => [...tabs, {…}]))`.
 */
export const useTabbedPageStore = defineComponentStore(
	'tabbedPage',
	({getTabs}) => {
		const extender = useExtender();
		const fns = extender.addFns({getTabs});
		const tabs = computed(() => fns.getTabs());

		return {tabs, extender};
	},
);
