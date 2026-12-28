<template>
	<ItemTable
		:label="t('manager.importExport.runs')"
		:description="t('manager.importExport.runs.description')"
		:items="store.runs"
		:columns="store.columns"
		:cells="{ToolRunManagerCellStatus}"
		:get-item-actions="store.getItemActions"
		:pagination="store.pagination"
		:is-loading="store.isLoading"
		:empty-text="t('common.noItemsFound')"
		@action="(name, run) => store[name](run)"
		@set-page="store.setCurrentPage"
	/>
</template>

<script setup>
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import ToolRunManagerCellStatus from './ToolRunManagerCellStatus.vue';
import {useToolRunManagerStore} from './toolRunManagerStore.js';

const props = defineProps({
	/** From the API, with its operations */
	tool: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useToolRunManagerStore(props, props.tool.name);
</script>
