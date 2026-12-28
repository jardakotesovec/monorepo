<template>
	<TableCell no-wrap>
		<div v-for="role in getPresentRoles(user)" :key="role.id">
			{{ role.startDate ? formatShortDate(role.startDate) : '\u00a0' }}
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useDate} from '@/composables/useDate';
import {getPresentRoles} from './userRoles.js';

defineProps({user: {type: Object, required: true}});

const {formatShortDate} = useDate();
</script>
