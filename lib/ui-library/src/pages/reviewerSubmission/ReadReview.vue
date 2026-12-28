<template>
	<div class="space-y-6">
		<section v-if="review.recommendation">
			<h2 class="mb-2 text-2xl-bold">
				{{ t('reviewer.article.recommendation') }}
			</h2>
			<p class="text-lg-normal">{{ localize(review.recommendation.title) }}</p>
		</section>
		<section>
			<h2 class="mb-2 text-2xl-bold">
				{{ localize(review.form?.title) || t('submission.review') }}
			</h2>
			<ReviewContent :review="{form: review.form, comments}" />
		</section>
		<ReviewFileList
			v-if="review.attachments.length"
			:label="t('reviewer.submission.reviewRound.attachments')"
			:description="
				t('reviewer.submission.reviewRound.attachments.description')
			"
			:files="review.attachments"
		/>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import ReviewContent from '@/managers/ReviewerManager/ReviewContent.vue';
import ReviewFileList from './ReviewFileList.vue';

/** What the reviewer has written, when it cannot be changed any more */
const props = defineProps({
	/** From `me/reviewAssignments/{id}` */
	review: {type: Object, required: true},
});

const {t, localize} = useLocalize();

const comments = computed(() =>
	[
		{id: 'author', text: props.review.commentForAuthor, isForAuthor: true},
		{id: 'editor', text: props.review.commentForEditor, isForAuthor: false},
	].filter(({text}) => text),
);
</script>
