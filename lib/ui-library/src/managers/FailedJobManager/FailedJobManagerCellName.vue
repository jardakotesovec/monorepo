<template>
	<TableCell :is-row-header="isRowHeader">
		<div>{{ item.name }}</div>
		<div class="break-all text-sm-normal text-secondary">{{ item.error }}</div>
		<div v-if="item.obstacle" class="mt-1 text-sm-normal">
			{{ item.obstacle }}
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({
	item: {type: Object, required: true},
	isRowHeader: {type: Boolean, default: false},
});
</script>
