<template>
	<Spinner v-if="store.isLoading" />
	<div v-else-if="!store.review">
		<h1 class="app__pageHeading">
			{{ t('user.authorization.submissionReviewer') }}
		</h1>
		<PkpButton is-link @click="store.openAssignments()">
			{{ t('navigation.reviewAssignments') }}
		</PkpButton>
	</div>
	<div v-else-if="store.review.status === 'declined'">
		<h1 v-strip-unsafe-html="heading" dir="auto" class="app__pageHeading"></h1>
		<p class="mb-4 text-lg-normal">
			{{ t('editor.review.requestDeclined') }}
			({{ formatShortDate(store.review.answeredAt) }})
		</p>
		<PkpButton is-link @click="store.openAssignments()">
			{{ t('navigation.reviewAssignments') }}
		</PkpButton>
	</div>
	<div v-else>
		<h1 v-strip-unsafe-html="heading" dir="auto" class="app__pageHeading"></h1>
		<section
			v-if="store.review.previousReviews.length"
			class="mb-4 border border-light bg-secondary p-6 text-base-normal"
		>
			<h2 class="text-lg-bold text-heading">
				{{ t('reviewer.submission.reviewRound.info') }}
			</h2>
			<p v-for="previous in store.review.previousReviews" :key="previous.id">
				{{ describePrevious(previous) }}
				<PkpButton
					is-link
					class="ms-4"
					@click="store.openPreviousReview(previous)"
				>
					{{
						t('reviewer.submission.reviewRound.info.read', {
							round: previous.round,
						})
					}}
				</PkpButton>
			</p>
		</section>
		<Notification v-if="store.isUnfinished" class="mb-4" type="warning">
			{{ t('reviewer.submission.reviewRound.reviewNotCompleted') }}
		</Notification>
		<Tabs
			:label="t('reviewer.article.reviewSteps')"
			:active-tab="store.activeTab"
			@update:active-tab="store.setActiveTab"
		>
			<Tab
				v-for="{id, label, component, isDisabled} in store.steps"
				:id="id"
				:key="id"
				:label="label"
				:is-disabled="isDisabled"
			>
				<component
					:is="Components[component] ?? component"
					v-if="!isDisabled"
				/>
			</Tab>
		</Tabs>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import Tab from '@/components/Tabs/Tab.vue';
import Tabs from '@/components/Tabs/Tabs.vue';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useDate} from '@/composables/useDate';
import {useLeaveGuard} from '@/composables/useLeaveGuard';
import {useLocalize} from '@/composables/useLocalize';
import ReviewStepCompletion from './ReviewStepCompletion.vue';
import ReviewStepGuidelines from './ReviewStepGuidelines.vue';
import ReviewStepRequest from './ReviewStepRequest.vue';
import ReviewStepReview from './ReviewStepReview.vue';
import {useReviewerSubmissionPageStore} from './reviewerSubmissionPageStore';

/** Where a reviewer answers the request for a review, and writes it */
const props = defineProps({
	submissionId: {type: String, required: true},
	/** Which of their reviews of it, by default the last one */
	reviewId: {type: String, default: null},
	/** To begin with, by default the furthest one that is open */
	step: {type: Number, default: null},
});

const Components = {
	ReviewStepCompletion,
	ReviewStepGuidelines,
	ReviewStepRequest,
	ReviewStepReview,
};

const {t} = useLocalize();
const {formatShortDate} = useDate();
const store = useReviewerSubmissionPageStore(props);
useDataChangedProvider();
// The steps keep what was typed, so only leaving the page loses something.
useLeaveGuard(() => store.changedForms.size > 0);

function describePrevious({round, declinedAt, submittedAt}) {
	if (declinedAt) {
		return t('reviewer.submission.reviewRound.info.declinedOn', {
			round,
			declinedOn: formatShortDate(declinedAt),
		});
	}
	return submittedAt
		? t('reviewer.submission.reviewRound.info.submittedOn', {
				round,
				submittedOn: formatShortDate(submittedAt),
			})
		: t('reviewer.submission.reviewRound.info.notCompleted', {round});
}

const heading = computed(
	() =>
		`${t('semicolon', {label: t('submission.review')})} ${store.review.title}`,
);
</script>
