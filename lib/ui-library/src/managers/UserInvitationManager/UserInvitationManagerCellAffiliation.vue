<template>
	<TableCell>{{ localize(invitation.affiliation) }}</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({invitation: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
