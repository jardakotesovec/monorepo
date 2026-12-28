<template>
	<TableCell :is-row-header="true">
		<span class="text-base-normal">
			{{ getReviewerName(reviewAssignment, t) }}
		</span>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getReviewerName} from './reviewerName';

defineProps({reviewAssignment: {type: Object, required: true}});

const {t} = useLocalize();
</script>
