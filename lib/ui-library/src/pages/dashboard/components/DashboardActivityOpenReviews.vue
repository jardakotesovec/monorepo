<template>
	<div>
		<div>{{ t('dashboard.reviewersAssigned') }}:</div>
		<div class="mt-1 flex gap-x-1">
			<PkpPopover v-for="review in reviews" :key="review.id">
				<template #button>
					<UserAvatar
						size-variant="small"
						:user-id="review.reviewer.id"
						:initials="review.reviewer.initials"
					/>
					<span class="-screenReader">{{ review.reviewer.name }}</span>
				</template>
				<ReviewActivityIndicatorPopover
					:reviewer-name="review.reviewer.name"
					:review-method="review.reviewMethod"
				/>
			</PkpPopover>
		</div>
	</div>
</template>

<script setup>
import PkpPopover from '@/components/Popover/Popover.vue';
import UserAvatar from '@/components/UserAvatar/UserAvatar.vue';
import {useLocalize} from '@/composables/useLocalize';
import ReviewActivityIndicatorPopover from './ReviewActivityIndicatorPopover/ReviewActivityIndicatorPopover.vue';

/** For the author: who has written the open reviews that can be read now */
defineProps({reviews: {type: Array, required: true}});

const {t} = useLocalize();
</script>
