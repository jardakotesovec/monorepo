<template>
	<TableCell>{{ getLevelName(userGroup.role) }}</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useRoleLevels} from './roleLevels.js';

defineProps({userGroup: {type: Object, required: true}});

const {getLevelName} = useRoleLevels();
</script>
