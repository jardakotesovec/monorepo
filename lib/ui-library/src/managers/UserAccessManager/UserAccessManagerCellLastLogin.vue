<template>
	<TableCell no-wrap>
		{{ user.lastLoginAt ? formatShortDate(user.lastLoginAt) : '' }}
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useDate} from '@/composables/useDate';

defineProps({user: {type: Object, required: true}});

const {formatShortDate} = useDate();
</script>
