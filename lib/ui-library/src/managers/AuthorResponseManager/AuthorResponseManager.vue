<template>
	<section
		class="flex items-center justify-between border border-light p-4"
		:aria-labelledby="headingId"
		data-cy="author-response-manager"
	>
		<div>
			<h3 :id="headingId" class="mb-2 text-lg-bold">
				{{ t('submission.reviewRound.authorResponse') }}
			</h3>
			<p class="text-sm-normal">
				{{
					isSubmitted
						? t('editor.submission.reviewRound.responseWasSubmitted', {
								userFullName: reviewRound.authorResponse.submittedBy,
							})
						: t('submission.reviewRound.respondToReviews')
				}}
			</p>
		</div>
		<PkpButton v-if="isSubmitted" is-secondary @click="view">
			{{
				t('submission.reviewRound.authorReviewResponse.viewSubmittedResponse')
			}}
		</PkpButton>
		<PkpButton
			v-else-if="reviewRound.can.submitAuthorResponse"
			is-secondary
			@click="respond"
		>
			{{ t('submission.reviewRound.authorReviewResponse.submit') }}
		</PkpButton>
	</section>
</template>

<script setup>
import {computed, useId} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import PkpButton from '@/components/Button/Button.vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import AuthorResponseModal from './AuthorResponseModal.vue';
import {useAuthorResponseForms} from './useAuthorResponseForms';

/** What the authors answer to the reviews of a round: for the authors */
const props = defineProps({
	submission: {type: Object, required: true},
	stage: {type: String, required: true},
	/** From `submissions/{id}/reviewRounds` */
	reviewRound: {type: Object, required: true},
});

const {t} = useLocalize();
const {openSideModal} = useModal();
const {openAnswerForm} = useAuthorResponseForms();
const {triggerDataChange} = useDataChanged();
const headingId = useId();

const isSubmitted = computed(
	() => !!props.reviewRound.authorResponse.submittedAt,
);

function view() {
	openSideModal(AuthorResponseModal, {
		submission: props.submission,
		reviewRound: props.reviewRound,
		onChange: triggerDataChange,
	});
}

function respond() {
	openAnswerForm(
		{submission: props.submission, reviewRound: props.reviewRound},
		triggerDataChange,
	);
}

/** The emails that ask for a response have a link that opens it at once, but only once. */
const route = useRoute();
const router = useRouter();
if (route?.query.reviewResponseAction === 'respond') {
	router.replace({query: {...route.query, reviewResponseAction: undefined}});
	if (isSubmitted.value) {
		view();
	} else if (props.reviewRound.can.submitAuthorResponse) {
		respond();
	}
}
</script>
