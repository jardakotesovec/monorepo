import {computed, toValue} from 'vue';
import {useRoute, useRouter} from 'vue-router';

/**
 * The open tab, kept in the hash of the address: `#setup/menus`
 *
 * @param {string|Function} defaultTab - Its id, or a function that returns it
 *
 * For `<PkpTabs v-model:active-tab="activeTab">`. Tabs within a tab are level 1.
 */
export function useRouteTab(defaultTab, {level = 0} = {}) {
	const route = useRoute();
	const router = useRouter();

	const getPath = () => route.hash.slice(1).split('/');
	/** The open tab within each tab, so that it is open again when the user comes back. */
	const lastTabsWithin = {};

	const activeTab = computed({
		get: () => getPath()[level] || toValue(defaultTab),
		set: (tab) => {
			const path = getPath();
			// The address need not name the tab that is open at first.
			lastTabsWithin[path[level] || toValue(defaultTab)] = path.slice(
				level + 1,
			);
			const newPath = [
				...path.slice(0, level),
				tab,
				...(lastTabsWithin[tab] ?? []),
			];
			router.push({
				hash: `#${newPath.join('/')}`,
				query: route.query,
			});
		},
	});

	return {activeTab};
}
