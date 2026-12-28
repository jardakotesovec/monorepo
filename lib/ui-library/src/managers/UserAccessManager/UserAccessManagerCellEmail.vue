<template>
	<TableCell>
		<span class="break-words" style="overflow-wrap: anywhere">
			{{ user.email }}
		</span>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({user: {type: Object, required: true}});
</script>
