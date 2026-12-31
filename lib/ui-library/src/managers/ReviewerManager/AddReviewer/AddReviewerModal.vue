<template>
	<SideModalBody>
		<template #title>{{ t('editor.submission.addReviewer') }}</template>
		<SideModalLayoutBasic>
			<div v-if="step !== 'search'" class="mb-4">
				<PkpButton is-link @click="step = 'search'">
					{{ t('editor.submission.backToSearch') }}
				</PkpButton>
			</div>
			<h2 ref="heading" tabindex="-1" class="mb-4 text-xl-bold outline-none">
				{{ stepTitle }}
			</h2>

			<!-- kept, so that the search is still there on the way back -->
			<div v-show="step === 'search'">
				<div v-if="round?.can.createReviewer" class="mb-6 flex gap-x-2">
					<PkpButton @click="openCreate()">
						{{ t('editor.review.createReviewer') }}
					</PkpButton>
					<PkpButton @click="openEnroll()">
						{{ t('editor.review.enrollReviewer.short') }}
					</PkpButton>
				</div>
				<template v-if="round">
					<SubmissionAuthors
						:submission-id="submissionId"
						:publication-id="round.publicationId"
					/>
					<SuggestedReviewers
						:key="listVersion"
						:submission-id="submissionId"
						:review-round-id="reviewRoundId"
						:can-create-reviewer="round.can.createReviewer"
						@select="followSuggestion"
					/>
				</template>
				<ReviewerCandidateList
					:key="listVersion"
					:title="t('user.role.reviewers')"
					:submission-id="submissionId"
					:review-round-id="reviewRoundId"
					:select-label="t('editor.submission.selectReviewer')"
					@select="openRequest"
				/>
			</div>

			<div v-if="step === 'enroll'">
				<div v-if="userGroupOptions.length > 1" class="mb-6">
					<label class="block text-base-bold" :for="userGroupInputId">
						{{ t('editor.review.userGroupSelect') }}
					</label>
					<SelectInput
						:id="userGroupInputId"
						v-model="userGroupId"
						class="pkpFormField__input mt-1"
						:options="userGroupOptions"
					/>
				</div>
				<div v-if="isOnMasthead" class="mb-6">
					<div class="text-base-bold">{{ t('manager.setup.masthead') }}</div>
					<div class="mt-1">{{ t('invitation.masthead.show') }}</div>
				</div>
				<div v-if="suggestedAccount" class="flex items-center gap-x-4">
					<span class="text-lg-bold">
						{{ withAddress(suggestedAccount.name, suggestedAccount, t) }}
					</span>
					<PkpButton
						:is-disabled="isEnrolling"
						@click="enroll(suggestedAccount)"
					>
						{{ t('editor.review.enrollReviewer.short') }}
					</PkpButton>
				</div>
				<ReviewerCandidateList
					v-else
					:title="t('editor.submission.findAndSelectUser')"
					pool="others"
					:submission-id="submissionId"
					:review-round-id="reviewRoundId"
					:select-label="t('editor.review.enrollReviewer.short')"
					@select="enroll"
				/>
			</div>

			<BuiltForm
				v-if="step === 'create'"
				id="reviewerCreate"
				:build="(form) => buildCreateForm(form, choices, chosenSuggestion)"
				warn-on-close
				@success="(person) => openRequest(person, {isNew: true})"
			/>

			<BuiltForm
				v-if="step === 'request'"
				id="reviewerRequest"
				:build="buildRequest"
				warn-on-close
				@success="onAssigned"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, inject, nextTick, ref, useId, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import SelectInput from '@/components/SelectInput/SelectInput.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {withAddress} from '../reviewerName';
import ReviewerCandidateList from './ReviewerCandidateList.vue';
import SubmissionAuthors from './SubmissionAuthors.vue';
import SuggestedReviewers from './SuggestedReviewers.vue';
import {useAddReviewerForms} from './useAddReviewerForms';

/**
 * To find a reviewer and to ask them: somebody who reviews for the journal
 * already, another person of the journal, or a new one. The last two become
 * reviewers first, and then the request is written as for everybody else.
 */
const props = defineProps({
	submissionId: {type: Number, required: true},
	reviewRoundId: {type: Number, required: true},
	/** Of the authors: begin with this person */
	suggestion: {type: Object, default: null},
	/** Somebody became a reviewer, or was asked. */
	onChange: {type: Function, required: true},
});

const closeModal = inject('closeModal');
const {t} = useLocalize();
const {notify} = useNotify();
const {buildRequestForm, buildCreateForm, getUserGroupOptions, isOnMasthead} =
	useAddReviewerForms(props);

/** search, enroll, create or request */
const step = ref('search');
const heading = ref(null);
const listVersion = ref(0);
const reviewer = ref(null);
const chosenSuggestion = ref(null);
const suggestedAccount = ref(null);
const userGroupInputId = useId();
const userGroupId = ref(null);

const roundPath = `submissions/${props.submissionId}/reviewRounds/${props.reviewRoundId}`;

const {data: roundData, fetch: fetchRound} = useFetch(useUrl(roundPath).apiUrl);
const round = computed(() => roundData.value?.data);

/** What can be chosen for a request, with the email if it is known who gets it */
const choicesQuery = ref({});
const {data: choicesData, fetch: fetchChoices} = useFetch(
	useUrl(`${roundPath}/newAssignment`).apiUrl,
	{query: choicesQuery},
);
const choices = computed(() => choicesData.value?.data);
const userGroupOptions = computed(() =>
	choices.value ? getUserGroupOptions(choices.value) : [],
);

const stepTitle = computed(
	() =>
		({
			search: t('editor.submission.findAndSelectReviewer'),
			enroll: t('editor.review.enrollReviewer'),
			create: t('editor.review.createReviewer'),
			request: `${t('editor.submission.selectedReviewer')}: ${withAddress(reviewer.value?.name, reviewer.value ?? undefined, t)}`,
		})[step.value],
);

watch(step, async () => {
	await nextTick();
	heading.value.focus();
});

async function loadChoices(query = {}) {
	choicesQuery.value = query;
	await fetchChoices({clearData: true});
	return !!choices.value;
}

async function openRequest(person, {isNew = false} = {}) {
	if (isNew) {
		// The lists do not know it yet, here and on the page behind.
		listVersion.value++;
		props.onChange();
	}
	if (await loadChoices({reviewerId: person.id})) {
		reviewer.value = person;
		step.value = 'request';
	} else {
		step.value = 'search';
	}
}

async function openCreate(suggestion = null) {
	if (await loadChoices()) {
		chosenSuggestion.value = suggestion;
		step.value = 'create';
	}
}

async function openEnroll(account = null) {
	if (await loadChoices()) {
		suggestedAccount.value = account;
		userGroupId.value = choices.value.userGroups[0]?.id;
		step.value = 'enroll';
	}
}

/** The suggested person may review here already, or have an account, or be new. */
async function followSuggestion({id}) {
	// The list can be older than the account, which was made a moment ago.
	const {data, fetch} = useFetch(
		useUrl(`submissions/${props.submissionId}/reviewerSuggestions/${id}`)
			.apiUrl,
	);
	await fetch();
	const suggestion = data.value?.data;
	if (!suggestion) {
		return;
	}
	const {account} = suggestion.outcome;
	if (account?.isReviewer) {
		return openRequest(account);
	}
	return account ? openEnroll(account) : openCreate(suggestion);
}

const enrollBody = ref(null);
const {
	data: enrolled,
	fetch: sendEnroll,
	isLoading: isEnrolling,
	isSuccess: isEnrolled,
} = useFetch(
	useUrl(`submissions/${props.submissionId}/reviewerCandidates`).apiUrl,
	{method: 'POST', body: enrollBody},
);

async function enroll({id}) {
	enrollBody.value = {
		reviewRoundId: props.reviewRoundId,
		userId: id,
		userGroupId: userGroupId.value,
	};
	await sendEnroll();
	if (isEnrolled.value) {
		openRequest(enrolled.value.data, {isNew: true});
	}
}

let requestForm = null;
function buildRequest(form) {
	requestForm = form;
	buildRequestForm(form, reviewer.value, choices.value);
}

function onAssigned() {
	const reviewerName = reviewer.value.name;
	closeModal();
	notify(
		requestForm.getValue('skipEmail')
			? t('notification.addedReviewerNoEmail', {reviewerName})
			: t('notification.addedReviewer', {reviewerName}),
		'success',
	);
	props.onChange();
}

fetchRound();
if (props.suggestion) {
	followSuggestion(props.suggestion);
}
</script>
