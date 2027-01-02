<template>
	<SideModalBody>
		<template #title>
			{{
				review
					? t('reviewer.submission.reviewRound.info.modal.title', {
							round: review.round,
						})
					: ''
			}}
		</template>
		<template v-if="review" #description>{{ review.title }}</template>
		<template v-if="!review" #post-description><Spinner /></template>
		<SideModalLayout2Columns v-if="review">
			<template #left>
				<div class="p-5">
					<ReadReview v-if="review.status === 'submitted'" :review="review" />
					<p v-else class="text-lg-normal">
						{{
							review.status === 'declined'
								? t('editor.review.requestDeclined')
								: t('reviewer.submission.reviewRound.reviewNotCompleted')
						}}
					</p>
					<ReviewFileList
						v-if="review.files?.length"
						class="mt-6"
						:label="t('reviewer.submission.reviewRound.files')"
						:description="
							t('reviewer.submission.reviewRound.files.description')
						"
						:files="review.files"
					/>
				</div>
			</template>
			<template v-if="review.submission" #right1>
				<h2 class="mb-4 text-2xl-bold">
					{{ t('reviewer.submission.reviewRound.metadata') }}
				</h2>
				<template v-if="localize(review.submission.section)">
					<h3 class="text-lg-bold">
						{{ t('reviewer.submission.reviewRound.metadata.type') }}
					</h3>
					<p class="mb-4">{{ localize(review.submission.section) }}</p>
				</template>
				<template v-if="localize(review.submission.abstract)">
					<h3 class="text-lg-bold">
						{{ t('reviewer.submission.reviewRound.metadata.abstract') }}
					</h3>
					<div
						v-strip-unsafe-html="localize(review.submission.abstract)"
						dir="auto"
						class="semantic-defaults mb-4"
					></div>
				</template>
				<template v-if="keywords">
					<h3 class="text-lg-bold">
						{{ t('reviewer.submission.reviewRound.metadata.keywords') }}
					</h3>
					<p>{{ keywords }}</p>
				</template>
			</template>
			<template #right2>
				<h2 class="mb-4 text-2xl-bold">
					{{ t('reviewer.submission.reviewRound.general') }}
				</h2>
				<dl>
					<template v-for="{label, date} in dates" :key="label">
						<dt class="text-lg-bold">{{ label }}</dt>
						<dd class="mb-4">{{ formatShortDate(date) }}</dd>
					</template>
				</dl>
			</template>
		</SideModalLayout2Columns>
	</SideModalBody>
</template>

<script setup>
import {computed} from 'vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayout2Columns from '@/components/Modal/SideModalLayout2Columns.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import ReadReview from './ReadReview.vue';
import ReviewFileList from './ReviewFileList.vue';

/** What the reviewer did in an earlier round */
const props = defineProps({
	reviewId: {type: Number, required: true},
});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();

const {data, fetch} = useFetch(
	useUrl(`me/reviewAssignments/${props.reviewId}`).apiUrl,
);
fetch();
const review = computed(() => data.value?.data);

const keywords = computed(() =>
	(localize(review.value?.submission.keywords) || [])
		.map(({name}) => name)
		.join(t('common.commaListSeparator')),
);

const dates = computed(() => {
	const isDeclined = review.value.status === 'declined';

	return [
		{
			label: t('reviewer.submission.reviewRequestDate'),
			date: review.value.assignedAt,
		},
		{
			label: t('reviewer.submission.responseDueDate'),
			date: review.value.responseDueDate,
		},
		{
			label: isDeclined
				? t('reviewer.submission.reviewRound.reviewDeclineDate')
				: t('reviewer.submission.acceptedOn'),
			date: review.value.answeredAt,
		},
		{
			label: t('reviewer.submission.reviewDueDate'),
			date: isDeclined ? null : review.value.dueDate,
		},
		{
			label: t('reviewer.submission.submittedOn'),
			date: review.value.submittedAt,
		},
	].filter(({date}) => date);
});
</script>
