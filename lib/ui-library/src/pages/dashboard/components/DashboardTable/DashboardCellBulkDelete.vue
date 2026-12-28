<template>
	<TableCellSelect
		:hidden="!store.bulkDeletableIds.includes(item.id)"
		:checked="store.bulkDeleteSelectedItems.includes(item.id)"
		:labelled-by="`submission-title-${item.id}`"
		@change="(isSelected) => store.bulkDeleteSelect(item.id, isSelected)"
	/>
</template>

<script setup>
import TableCellSelect from '@/components/Table/TableCellSelect.vue';
import {useDashboardPageStore} from '../../dashboardPageStore';

defineProps({item: {type: Object, required: true}});

const store = useDashboardPageStore();
</script>
