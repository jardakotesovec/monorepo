<template>
	<TableCell>
		<div class="max-w-sm break-words">
			{{ store.getReviewAssignmentActivity({reviewAssignment: item}) }}
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useDashboardPageStore} from '../../dashboardPageStore';

defineProps({item: {type: Object, required: true}});

const store = useDashboardPageStore();
</script>
