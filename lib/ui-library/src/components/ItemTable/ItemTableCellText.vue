<template>
	<TableCell :is-row-header="isRowHeader">
		<span v-if="isHtml" v-strip-unsafe-html="getText(item)" dir="auto"></span>
		<span v-else dir="auto">{{ getText(item) }}</span>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({
	item: {type: Object, required: true},
	/** `(item) => 'text'` */
	getText: {type: Function, required: true},
	/** For a title that may be in italics */
	isHtml: {type: Boolean, default: false},
	isRowHeader: {type: Boolean, default: false},
});
</script>
