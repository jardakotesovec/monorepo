<template>
	<nav :aria-label="t('navigation.breadcrumbLabel')" class="mb-2">
		<router-link
			class="text-base-normal text-primary hover:underline"
			:to="{name: 'tools'}"
		>
			{{ t('navigation.tools') }}
		</router-link>
	</nav>
	<TabbedPage
		v-if="tool"
		:key="tool.name"
		:name="`tool_${tool.name}`"
		:title="tool.title"
		:get-tabs="getTabs"
	>
		<template #notice>
			<p class="mb-4 text-base-normal">{{ tool.description }}</p>
		</template>
	</TabbedPage>
	<h1 v-else-if="isMissing" class="app__pageHeading">
		{{ t('api.404.resourceNotFound') }}
	</h1>
	<Spinner v-else />
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import TabbedPage from '@/components/TabbedPage/TabbedPage.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import ToolRunManager from '@/managers/ToolRunManager/ToolRunManager.vue';
import ToolOperation from './ToolOperation.vue';

/**
 * A tool for import and export: a tab for each of its operations, and one with
 * what was done lately. Plugins add tabs to the store `tabbedPage_tool_{name}`.
 */
const props = defineProps({
	/** Its name in the API, from the address */
	name: {type: String, required: true},
});

const {t} = useLocalize();

const isMissing = ref(false);
const {data, fetch} = useFetch(
	computed(
		() => useUrl(`tools/${encodeURIComponent(props.name)}`).apiUrl.value,
	),
	{onError: ({status}) => (isMissing.value = [403, 404].includes(status))},
);
const tool = computed(() => data.value?.data);

watch(
	() => props.name,
	() => {
		data.value = null;
		isMissing.value = false;
		fetch();
	},
	{immediate: true},
);

function getTabs() {
	return [
		...tool.value.operations.map((operation) => ({
			id: operation.name,
			label: operation.title,
			component: ToolOperation,
			props: {tool: tool.value, operation},
			isKept: true,
		})),
		{
			id: 'runs',
			label: t('manager.importExport.runs'),
			component: ToolRunManager,
			props: {tool: tool.value},
		},
	];
}
</script>
