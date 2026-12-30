<template>
	<div class="p-4">
		<h2 class="mb-2 text-2xl-bold">{{ t('reviewer.complete') }}</h2>
		<p class="mb-6 text-lg-normal">{{ t('reviewer.complete.whatNext') }}</p>
		<DiscussionManager
			v-if="store.submission && isMounted"
			:submission="store.submission"
			:stage="store.review.stage"
		/>
	</div>
</template>

<script setup>
import {onMounted, ref} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import DiscussionManager from '@/managers/DiscussionManager/DiscussionManager.vue';
import {useReviewerSubmissionPageStore} from './reviewerSubmissionPageStore';

const {t} = useLocalize();
const store = useReviewerSubmissionPageStore();

// Until then the review, which has just been submitted, still has its own list
// of the discussions, and there can only be one at a time.
const isMounted = ref(false);
onMounted(() => (isMounted.value = true));
</script>
