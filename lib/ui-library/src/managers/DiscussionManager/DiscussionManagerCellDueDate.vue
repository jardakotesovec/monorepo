<template>
	<TableCell fit-content>
		{{ task.dueDate ? formatShortDate(task.dueDate) : '' }}
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useDate} from '@/composables/useDate';

defineProps({
	/** From the API */
	task: {type: Object, required: true},
});

const {formatShortDate} = useDate();
</script>
