<template>
	<TableCell>
		<span style="overflow-wrap: anywhere">{{ invitation.email }}</span>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({invitation: {type: Object, required: true}});
</script>
