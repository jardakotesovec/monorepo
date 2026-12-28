<template>
	<TableCell>
		<div class="flex flex-col justify-center gap-y-2">
			<component
				:is="Components[entry.component] ?? entry.component"
				v-for="(entry, index) in store.getSubmissionActivity({
					submission: item,
				})"
				:key="index"
				v-bind="entry.props"
			/>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useDashboardPageStore} from '../../dashboardPageStore';
import DashboardActivityNotice from '../DashboardActivityNotice.vue';
import DashboardActivityOpenReviews from '../DashboardActivityOpenReviews.vue';
import DashboardActivityReviews from '../DashboardActivityReviews.vue';

defineProps({item: {type: Object, required: true}});

const Components = {
	DashboardActivityNotice,
	DashboardActivityOpenReviews,
	DashboardActivityReviews,
};

const store = useDashboardPageStore();
</script>
