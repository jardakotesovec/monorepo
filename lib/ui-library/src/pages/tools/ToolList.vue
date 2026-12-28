<template>
	<ListPanel :items="tools">
		<template #header>
			<PkpHeader>
				<h2>{{ t('navigation.tools.importExport') }}</h2>
				<Spinner v-if="isLoading" />
			</PkpHeader>
		</template>
		<template #itemsEmpty>
			{{ isLoading ? t('common.loading') : t('common.noItemsFound') }}
		</template>
		<template #item-title="{item}">
			<router-link
				class="text-primary hover:underline"
				:to="{name: 'tool', params: {tool: item.name}}"
			>
				{{ item.title }}
			</router-link>
		</template>
		<template #item-subtitle="{item}">{{ item.description }}</template>
	</ListPanel>
</template>

<script setup>
import {computed} from 'vue';
import PkpHeader from '@/components/Header/Header.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** What plugins offer to bring content in or take it out as a file */
const {t} = useLocalize();
const {data, isLoading, fetch} = useFetch(useUrl('tools').apiUrl);
fetch();

const tools = computed(() =>
	(data.value?.data ?? []).map((tool) => ({id: tool.name, ...tool})),
);
</script>
