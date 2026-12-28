<template>
	<TableCell>
		<div class="flex flex-col">
			<component
				:is="Components[item.component] || item.component"
				v-for="(item, index) in reviewerManagerStore.getCellStatusItems({
					reviewAssignment,
				})"
				:key="index"
				v-bind="item.props"
			></component>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useReviewerManagerStore} from './reviewerManagerStore';
import ReviewerManagerCellStatusInfo from './ReviewerManagerCellStatusInfo.vue';

const Components = {ReviewerManagerCellStatusInfo};

defineProps({reviewAssignment: {type: Object, required: true}});

const reviewerManagerStore = useReviewerManagerStore();
</script>
