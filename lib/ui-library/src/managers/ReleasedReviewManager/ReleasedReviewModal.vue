<template>
	<SideModalBody>
		<template #title>{{ review.reviewerName }}</template>
		<template #description>
			<span v-strip-unsafe-html="submission.title"></span>
		</template>
		<SideModalLayoutBasic>
			<div class="space-y-8">
				<div class="space-y-4">
					<Notification>
						{{
							t('common.completed.date', {
								dateCompleted: formatShortDateTime(review.submittedAt),
							})
						}}
					</Notification>
					<Notification v-if="review.recommendation">
						<strong>
							{{
								t('semicolon', {label: t('reviewer.article.recommendation')})
							}}
						</strong>
						{{ localize(review.recommendation.title) }}
					</Notification>
				</div>
				<section>
					<h2 class="mb-2 text-2xl-bold">
						{{ t('editor.review.reviewerComments') }}
					</h2>
					<ReviewContent :review="review" for-author />
				</section>
				<FileManager
					namespace="REVIEWER_ATTACHMENT_FILES"
					stage="review"
					:submission="submission"
					:review-assignment-id="review.id"
					read-only
				/>
			</div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Notification from '@/components/Notification/Notification.vue';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import FileManager from '@/managers/FileManager/FileManager.vue';
import ReviewContent from '@/managers/ReviewerManager/ReviewContent.vue';

/** A review as its authors can read it. It is an open one, so it says who wrote it. */
defineProps({
	submission: {type: Object, required: true},
	/** From `submissions/{id}/reviews` */
	review: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const {formatShortDateTime} = useDate();
// The page below is not the parent of a window, so the files need one of their own.
useDataChangedProvider();
</script>
