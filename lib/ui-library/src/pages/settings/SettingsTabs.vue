<template>
	<PkpTabs
		:active-tab="shownTab"
		:is-side-tabs="level > 0"
		:label="label"
		@update:active-tab="activeTab = $event"
	>
		<PkpTab v-for="tab in tabs" :id="tab.id" :key="tab.id" :label="tab.label">
			<template v-if="openedTabs.has(tab.id)">
				<SettingsTabs
					v-if="tab.tabs"
					:tabs="tab.tabs"
					:label="tab.label"
					:level="level + 1"
				/>
				<component :is="tab.component" v-else v-bind="tab.props" />
			</template>
		</PkpTab>
	</PkpTabs>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import PkpTab from '@/components/Tabs/Tab.vue';
import PkpTabs from '@/components/Tabs/Tabs.vue';
import {useRouteTab} from '@/composables/useRouteTab';

const props = defineProps({
	/**
	 * `{id, label, component, props}`, or `{id, label, tabs}` for tabs within a tab.
	 * The component is a component or the name of a registered one.
	 */
	tabs: {type: Array, required: true},
	/** For screen readers */
	label: {type: String, required: true},
	level: {type: Number, default: 0},
});

const {activeTab} = useRouteTab(() => props.tabs[0].id, {
	level: props.level,
});

/** The address may name a tab that is not there. */
const shownTab = computed(() =>
	props.tabs.some(({id}) => id === activeTab.value)
		? activeTab.value
		: props.tabs[0].id,
);

/** What is in a tab is loaded when it is first opened, and stays as the user left it. */
const openedTabs = ref(new Set());
watch(shownTab, (id) => openedTabs.value.add(id), {immediate: true});
</script>
