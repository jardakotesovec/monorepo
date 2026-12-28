<template>
	<!-- On a phone it is above the page, so that forms have the whole width. -->
	<nav
		id="app-nav"
		class="border-light flex max-h-[50vh] flex-none overflow-y-auto border-b sm:sticky sm:top-12 sm:h-[calc(100vh-3rem)] sm:max-h-none sm:overflow-visible sm:border-b-0"
		:aria-label="t('common.navigation.site')"
	>
		<SideMenu
			v-bind="sideMenuProps"
			background-variant="bg-secondary"
			@search-submit="search"
		/>
	</nav>
</template>

<script setup>
import {computed, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import SideMenu from '@/components/SideMenu/SideMenu.vue';
import {useSideMenu} from '@/composables/useSideMenu.js';
import {useLocalize} from '@/composables/useLocalize';
import {SEARCH_VIEW} from '@/pages/dashboard/dashboardAddress';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {findActiveKey, findGroup} from './menu.js';

const props = defineProps({
	/** From getMenuItems(). */
	items: {type: Array, required: true},
});

const {t} = useLocalize();
const router = useRouter();
const route = useRoute();
const submissionViews = useSubmissionViewsStore();

function toMenuItem({route: name, query, items, ...item}) {
	if (items) {
		return {...item, items: items.map(toMenuItem)};
	}
	return name
		? {
				...item,
				href: router.resolve({name, query}).href,
				action: 'open',
				actionArgs: {name, query},
			}
		: item;
}

const {sideMenuProps, setActiveItemKey, setExpandedKeys} = useSideMenu(
	computed(() => props.items.map(toMenuItem)),
	{onActionFn: (_, {name, query}) => router.push({name, query})},
);

const activeKey = computed(() => findActiveKey(props.items, route));
const activeGroup = computed(
	() => findGroup(props.items, activeKey.value)?.key ?? null,
);

// Only the group of the page is open. What somebody opens stays so until they go to another group.
// The menu can be there before its lists of submissions: then the group of the page comes later, and nobody has gone anywhere.
let isGroupKnown = activeGroup.value !== null;
watch(activeGroup, () => {
	if (isGroupKnown) {
		setExpandedKeys([]);
	}
	isGroupKnown = true;
});
watch(activeKey, (key) => setActiveItemKey(key ?? ''), {immediate: true});

/** Looks in all submissions the editor sees. Without a phrase back to the list from before. */
function search(phrase) {
	const name = 'dashboard.editorial';
	if (phrase) {
		router.push({name, query: {view: SEARCH_VIEW, search: phrase}});
	} else if (route.name === name && route.query.view === SEARCH_VIEW) {
		router.push({name, query: {view: submissionViews.lastView.editorial}});
	}
}
</script>
