<template>
	<TableCell :is-row-header="true">
		<span class="ms-8 text-lg-normal">{{ localize(item.title) }}</span>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({item: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
