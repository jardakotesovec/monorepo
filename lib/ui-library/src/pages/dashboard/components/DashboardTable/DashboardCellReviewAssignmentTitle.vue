<template>
	<TableCell
		:id="`submission-title-${item.id}`"
		class="max-w-[25em]"
		is-row-header
	>
		<div
			v-strip-unsafe-html="item.title"
			dir="auto"
			class="truncate text-lg-semibold"
		></div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({item: {type: Object, required: true}});
</script>
