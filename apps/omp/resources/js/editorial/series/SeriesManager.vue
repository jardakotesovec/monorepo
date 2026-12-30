<template>
	<ItemTable
		:label="t('series.series')"
		:items="seriesManagerStore.series"
		:columns="seriesManagerStore.columns"
		:get-item-actions="seriesManagerStore.getItemActions"
		:ordering="seriesManagerStore.ordering"
		:is-loading="seriesManagerStore.isLoading"
		:empty-text="t('manager.series.noneCreated')"
		@action="(name, series) => seriesManagerStore[name](series)"
	>
		<template #top-controls>
			<PkpButton @click="seriesManagerStore.seriesAdd()">
				{{ t('manager.series.create') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSeriesManagerStore} from './seriesManagerStore.js';

const {t} = useLocalize();
const seriesManagerStore = useSeriesManagerStore();
</script>
