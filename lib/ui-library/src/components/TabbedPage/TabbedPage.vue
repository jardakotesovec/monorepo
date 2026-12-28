<template>
	<h1 class="app__pageHeading">{{ title }}</h1>
	<slot name="notice" />
	<PkpTabs v-model:active-tab="activeTab" :label="title">
		<PkpTab
			v-for="tab in tabbedPageStore.tabs"
			:id="tab.id"
			:key="tab.id"
			:label="tab.label"
		>
			<component
				:is="tab.component"
				v-if="activeTab === tab.id || (tab.isKept && openedTabs.has(tab.id))"
				v-bind="tab.props"
			/>
		</PkpTab>
	</PkpTabs>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import PkpTab from '@/components/Tabs/Tab.vue';
import PkpTabs from '@/components/Tabs/Tabs.vue';
import {useTabbedPageStore} from './tabbedPageStore.js';

/**
 * A page with a list in each of its tabs. The open tab is in the hash of the
 * address. The search, the filters and the page number in the address belong
 * to the list that is open, so they go when another tab is opened.
 *
 * If all tabs are forms, see SettingsPage.
 */
const props = defineProps({
	/** The last part of the name of the store, for plugins: `tabbedPage_payments` */
	name: {type: String, required: true},
	title: {type: String, required: true},
	/**
	 * Returns the tabs: `{id, label, component, props, isKept}`. The component is a component
	 * or the name of a registered one. With `isKept` it stays when another tab is opened,
	 * for a form with what was entered.
	 */
	getTabs: {type: Function, required: true},
});

const tabbedPageStore = useTabbedPageStore(props, props.name);
const route = useRoute();
const router = useRouter();

const activeTab = computed({
	/** The address may name a tab that is not there. */
	get: () => {
		const {tabs} = tabbedPageStore;
		return (tabs.find(({id}) => `#${id}` === route.hash) ?? tabs[0])?.id;
	},
	set: (tab) => tab !== activeTab.value && router.push({hash: `#${tab}`}),
});

const openedTabs = ref(new Set());
watch(activeTab, (id) => openedTabs.value.add(id), {immediate: true});
</script>
