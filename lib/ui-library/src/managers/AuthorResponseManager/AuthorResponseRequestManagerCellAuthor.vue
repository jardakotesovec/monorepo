<template>
	<TableCell>{{ author.name }}</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({author: {type: Object, required: true}});
</script>
