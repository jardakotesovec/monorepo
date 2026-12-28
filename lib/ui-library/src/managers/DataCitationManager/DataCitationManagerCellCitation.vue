<template>
	<TableCell :is-row-header="true">
		<div v-if="item.identifier" class="text-lg-normal">
			{{ item.identifier }}
		</div>
		<div class="text-secondary">{{ item.title }}</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({item: {type: Object, required: true}});
</script>
