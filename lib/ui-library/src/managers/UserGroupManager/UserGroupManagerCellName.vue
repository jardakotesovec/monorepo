<template>
	<TableCell is-row-header>{{ localize(userGroup.name) }}</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({userGroup: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
