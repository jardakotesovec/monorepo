<template>
	<div class="space-y-6 p-4">
		<section v-if="review.can.respond">
			<h2 class="mb-2 text-2xl-bold">{{ t('reviewer.step1.request') }}</h2>
			<p class="text-lg-normal">{{ t('reviewer.step1.requestBoilerplate') }}</p>
		</section>
		<section>
			<h3 class="text-lg-bold">{{ t('submission.title') }}</h3>
			<p
				v-strip-unsafe-html="review.submission.title"
				dir="auto"
				class="text-lg-normal"
			></p>
		</section>
		<section v-if="localize(review.submission.abstract)">
			<h3 class="text-lg-bold">
				{{ t('reviewer.submission.abstract') }}
			</h3>
			<div
				v-strip-unsafe-html="localize(review.submission.abstract)"
				dir="auto"
				class="semantic-defaults text-lg-normal"
			></div>
		</section>
		<section>
			<h3 class="text-lg-bold">
				{{ t('editor.submissionReview.reviewType') }}
			</h3>
			<p class="text-lg-normal">{{ reviewType }}</p>
		</section>
		<ReviewFileList
			v-if="review.files"
			:label="t('reviewer.submission.reviewFiles')"
			:files="review.files"
		/>
		<PkpButton is-link class="-ms-3" @click="openDetails">
			{{ t('reviewer.step1.viewAllDetails') }}
		</PkpButton>

		<section>
			<h2 class="mb-2 text-2xl-bold">
				{{ t('reviewer.submission.reviewSchedule') }}
			</h2>
			<dl class="flex flex-wrap gap-x-10 gap-y-2 text-lg-normal">
				<div v-for="{label, date} in schedule" :key="label">
					<dt class="text-lg-bold">{{ label }}</dt>
					<dd>{{ formatShortDate(date) }}</dd>
				</div>
			</dl>
			<PkpButton
				is-link
				class="-ms-3 mt-2"
				@click="
					store.openText(
						t('reviewer.aboutDueDates'),
						t('reviewer.aboutDueDates.text'),
					)
				"
			>
				{{ t('reviewer.aboutDueDates') }}
			</PkpButton>
		</section>

		<BuiltForm
			v-if="canChange"
			id="reviewRequest"
			:key="review.status"
			:build="build"
			@success="onSuccess"
			@cancel="decline"
			@changed="(isChanged) => store.setChanged('reviewRequest', isChanged)"
		/>
		<section v-else-if="review.competingInterests.isAnswered">
			<h2 class="text-2xl-bold">
				{{ t('reviewer.submission.competingInterests') }}
			</h2>
			<div
				v-if="review.competingInterests.text"
				v-strip-unsafe-html="review.competingInterests.text"
				dir="auto"
				class="semantic-defaults mt-2 text-lg-normal"
			></div>
			<p v-else class="mt-2 text-lg-normal">
				{{ t('reviewer.submission.noCompetingInterests') }}
			</p>
		</section>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import ReviewFileList from './ReviewFileList.vue';
import ReviewerSubmissionDetailsModal from './ReviewerSubmissionDetailsModal.vue';
import {getReviewType} from './reviewType';
import {useReviewRequestForms} from './useReviewRequestForms';
import {useReviewerSubmissionPageStore} from './reviewerSubmissionPageStore';

/** What the review would be about, and the answer to the request */
const {t, localize} = useLocalize();
const {formatShortDate} = useDate();
const {openSideModal} = useModal();
const store = useReviewerSubmissionPageStore();
const {buildAnswerForm, openDeclineForm} = useReviewRequestForms();

const review = computed(() => store.review);
const canChange = computed(
	() => review.value.can.respond || review.value.can.write,
);
const reviewType = computed(() => getReviewType(review.value.reviewMethod, t));
const schedule = computed(() => [
	{
		label: t('reviewer.submission.reviewRequestDate'),
		date: review.value.assignedAt,
	},
	{
		label: t('reviewer.submission.responseDueDate'),
		date: review.value.responseDueDate,
	},
	{
		label: t('reviewer.submission.reviewDueDate'),
		date: review.value.dueDate,
	},
]);

function build(form) {
	buildAnswerForm(form, {
		review: review.value,
		path: store.path,
		save: store.save,
	});
}

function onSuccess(changed) {
	store.update(changed, 2);
}

/** @param {Object} values - Competing interests can be the reason. */
function decline(values) {
	openDeclineForm({path: store.path, values}, store.leaveDeclined);
}

function openDetails() {
	openSideModal(ReviewerSubmissionDetailsModal, {
		submission: review.value.submission,
	});
}
</script>
