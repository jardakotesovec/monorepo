<template>
	<TableCell>{{ localize(user.affiliation) }}</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({user: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
