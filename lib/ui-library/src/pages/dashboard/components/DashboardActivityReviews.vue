<template>
	<div class="flex gap-x-1">
		<PkpPopover
			v-for="review in submission.reviews.assignments"
			:key="review.id"
		>
			<template #button>
				<ReviewActivityIndicator
					v-bind="store.getReviewIndicatorProps({reviewAssignment: review})"
				/>
			</template>
			<ReviewActivityIndicatorPopover
				v-bind="store.getReviewPopoverProps({reviewAssignment: review})"
				@action="
					(name) =>
						store.runAction(name, {submission, reviewAssignment: review})
				"
			/>
		</PkpPopover>
	</div>
</template>

<script setup>
import PkpPopover from '@/components/Popover/Popover.vue';
import {useDashboardPageStore} from '../dashboardPageStore';
import ReviewActivityIndicator from './ReviewActivityIndicatorPopover/ReviewActivityIndicator.vue';
import ReviewActivityIndicatorPopover from './ReviewActivityIndicatorPopover/ReviewActivityIndicatorPopover.vue';

defineProps({submission: {type: Object, required: true}});

const store = useDashboardPageStore();
</script>
