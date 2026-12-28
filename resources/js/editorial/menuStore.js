import {computed} from 'vue';
import {useRoute} from 'vue-router';
import {useExtender} from '@/composables/useExtender';
import {SEARCH_VIEW} from '@/pages/dashboard/dashboardAddress';
import {useSessionStore} from '@/stores/sessionStore';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {isPageFor} from './access.js';
import {getMenuItems} from './menu.js';
import {addPluginPages} from './plugins/menu.js';
import {getSiteMenuItems} from './siteMenu.js';

/**
 * The main menu. Pages of plugins bring their entry with `pkp.registry.addPage()`;
 * for anything else plugins extend `getItems`.
 */
export const useMenuStore = defineComponentStore('menu', ({pluginPages}) => {
	const extender = useExtender();
	const fns = extender.addFns({getItems});
	const session = useSessionStore();
	const submissionViews = useSubmissionViewsStore();
	const route = useRoute();

	/** Without a journal this is the administration of the site. */
	function getItems() {
		const items = session.journal
			? getMenuItems({
					user: session.user,
					can: session.can,
					hasRole: session.hasRole,
					views: submissionViews.views,
					searchPhrase:
						route.query.view === SEARCH_VIEW ? route.query.search : '',
				})
			: getSiteMenuItems();

		return addPluginPages(items, pluginPages, (requires) =>
			isPageFor(session, requires),
		);
	}

	const items = computed(() => fns.getItems());

	return {items, extender};
});
