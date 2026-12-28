<template>
	<!-- A review has a number of its own, but people know the one of the submission. -->
	<TableCell>{{ item.submissionId ?? item.id }}</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({item: {type: Object, required: true}});
</script>
