<template>
	<div class="space-y-6 p-4">
		<ReviewFileList
			:label="t('reviewer.submission.reviewFiles')"
			:files="review.files ?? []"
		/>
		<PkpButton
			v-if="store.guidelines"
			is-link
			class="-ms-3"
			@click="
				store.openText(t('reviewer.submission.guidelines'), store.guidelines)
			"
		>
			{{ t('reviewer.submission.guidelines') }}
		</PkpButton>

		<BuiltForm
			v-if="review.can.write"
			id="review"
			:build="build"
			@success="(submitted) => store.update(submitted, 4)"
			@cancel="store.goTo(2)"
			@changed="(isChanged) => store.setChanged('review', isChanged)"
		/>
		<template v-else>
			<ReadReview :review="review" />
			<DiscussionManager
				v-if="!review.submittedAt && store.submission"
				:submission="store.submission"
				:stage="review.stage"
			/>
		</template>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useLocalize} from '@/composables/useLocalize';
import DiscussionManager from '@/managers/DiscussionManager/DiscussionManager.vue';
import ReadReview from './ReadReview.vue';
import ReviewFileList from './ReviewFileList.vue';
import {useReviewForm} from './useReviewForm';
import {useReviewerSubmissionPageStore} from './reviewerSubmissionPageStore';

/** The files to be reviewed, and the review */
const {t} = useLocalize();
const store = useReviewerSubmissionPageStore();
const {buildReviewForm} = useReviewForm();
const review = computed(() => store.review);

function build(form) {
	buildReviewForm(form, {
		review: review.value,
		submission: store.submission,
		path: store.path,
		save: store.save,
	});
}
</script>
