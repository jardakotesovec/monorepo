<template>
	<SideModalBody>
		<template #title>
			<span v-strip-unsafe-html="title"></span>
		</template>
		<template #post-description>
			<Spinner v-if="!isReady" />
			<p
				v-else-if="review.lastModifiedBy"
				class="text-lg-normal text-secondary"
			>
				{{
					t('editor.review.reviewLastModifiedBy', {
						username: review.lastModifiedBy,
					})
				}}
			</p>
		</template>
		<SideModalLayoutBasic v-if="isReady">
			<div class="space-y-8">
				<section>
					<div class="flex items-start justify-between gap-x-4">
						<div>
							<h2 class="text-2xl-bold">
								{{ getReviewerName(reviewAssignment, t) }}
							</h2>
							<p class="mt-1 text-lg-normal text-secondary">
								{{ t('editor.review.readConfirmation') }}
							</p>
						</div>
						<DropdownActions
							v-if="can('export')"
							class="flex-shrink-0"
							:actions="exportOptions"
							:label="t('editor.review.download')"
							@action="download"
						/>
					</div>
					<div class="mt-6 space-y-4">
						<Notification v-if="latestStep">
							<h2 class="inline">
								{{ t('semicolon', {label: latestStep.label}) }}
							</h2>
							{{ formatShortDateTime(latestStep.date) }}
						</Notification>
						<Notification v-if="review.recommendation">
							<h2 class="inline">
								{{
									t('semicolon', {label: t('reviewer.article.recommendation')})
								}}
							</h2>
							{{ localize(review.recommendation.title) }}
						</Notification>
					</div>
				</section>

				<section
					v-if="
						review.competingInterests.isAnswered ||
						review.competingInterests.isAsked
					"
				>
					<h2 class="text-2xl-bold">
						{{ t('reviewer.submission.competingInterests') }}
					</h2>
					<h3 class="mt-2 text-lg-bold">
						{{ t('editor.review.competingInterests.declaration') }}
					</h3>
					<p class="text-lg-normal">{{ declaration }}</p>
					<template v-if="review.competingInterests.text">
						<h3 class="mt-2 text-lg-bold">
							{{ t('reviewer.submission.competingInterests') }}
						</h3>
						<div
							v-strip-unsafe-html="review.competingInterests.text"
							dir="auto"
							class="semantic-defaults text-lg-normal"
						></div>
					</template>
				</section>

				<section>
					<h2 class="mb-2 text-2xl-bold">
						{{
							localize(review.form?.title) ||
							t('editor.review.reviewerComments')
						}}
					</h2>
					<p
						v-if="review.form && !localize(review.form.description)"
						class="mb-4 text-lg-normal text-secondary"
					>
						{{ t('editor.review.reviewerForm.description.default') }}
					</p>
					<ReviewContent :review="review" />
				</section>

				<FileManager
					namespace="REVIEWER_ATTACHMENT_FILES"
					stage="review"
					:submission="submission"
					:review-assignment-id="reviewAssignment.id"
					read-only
				/>

				<section v-if="review.recommendation || review.recommendations.length">
					<h2 class="text-2xl-bold">
						{{ t('editor.review.reviewerRecommendation') }}
					</h2>
					<p class="mb-2 text-lg-normal">
						{{ t('editor.review.reviewerRecommendation.description') }}
					</p>
					<h3 class="text-lg-bold">
						{{ t('reviewer.article.recommendation') }}
					</h3>
					<p class="text-lg-normal">
						{{ localize(review.recommendation?.title) || '—' }}
					</p>
				</section>

				<section v-if="can('rate')">
					<h2 class="text-2xl-bold">{{ t('editor.review.rateReviewer') }}</h2>
					<p class="mb-2 text-lg-normal">
						{{ t('editor.review.rateReviewer.description') }}
					</p>
					<ReviewDetailsRating
						:rating="reviewAssignment.rating"
						:is-saving="isRating"
						@change="rate"
					/>
				</section>
			</div>

			<div class="mt-6 border-t border-light pt-4">
				<p
					v-if="confirmObstacle"
					class="mb-4 text-end text-lg-normal text-secondary"
				>
					{{ confirmObstacle }}
				</p>
				<ButtonRow>
					<PkpButton is-warnable @click="closeModal()">
						{{ t('common.close') }}
					</PkpButton>
					<PkpButton v-if="can('editReview')" @click="editReview">
						{{ t('editor.review.modifyReview') }}
					</PkpButton>
					<PkpButton
						v-if="reviewAssignment.can.update"
						:is-disabled="!can('confirm') || !!confirmObstacle"
						@click="confirm"
					>
						{{ t('editor.review.markAsComplete') }}
					</PkpButton>
				</ButtonRow>
			</div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, inject, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import FileManager from '@/managers/FileManager/FileManager.vue';
import ReviewContent from './ReviewContent.vue';
import ReviewDetailsRating from './ReviewDetailsRating.vue';
import ReviewEditModal from './ReviewEditModal.vue';
import {lacksAnswer} from './reviewFields';
import {getLatestStep} from './reviewHistory';
import {getReviewerName} from './reviewerName';

/** What the reviewer wrote, and what an editor makes of it: read, rate, correct and confirm. */
const props = defineProps({
	submissionId: {type: Number, required: true},
	reviewAssignmentId: {type: Number, required: true},
	/** Is called after each change. */
	onChange: {type: Function, required: true},
});

const closeModal = inject('closeModal');
const {t, localize} = useLocalize();
const {formatShortDateTime} = useDate();
const {notify} = useNotify();
const {openDialog, openSideModal} = useModal();
const {confirmRequest} = useConfirmedRequest();
// The page below is not the parent of a window, so the files need one of their own.
const {triggerDataChange: reloadFiles} = useDataChangedProvider();

const path = `submissions/${props.submissionId}/reviewAssignments/${props.reviewAssignmentId}`;

const {data: submissionData, fetch: fetchSubmission} = useFetch(
	useUrl(`submissions/${props.submissionId}`).apiUrl,
);
const {data: assignmentData, fetch: fetchAssignment} = useFetch(
	useUrl(path).apiUrl,
);
const {data: reviewData, fetch: fetchReview} = useFetch(
	useUrl(`${path}/review`).apiUrl,
);

const submission = computed(() => submissionData.value?.data);
const reviewAssignment = computed(() => assignmentData.value?.data);
const review = computed(() => reviewData.value?.data);
const isReady = computed(
	() => !!(submission.value && reviewAssignment.value && review.value),
);
const can = (action) =>
	reviewAssignment.value.availableActions.includes(action);

const title = computed(() =>
	submission.value
		? `${t('semicolon', {label: t('editor.review.reviewDetails')})} ${submission.value.title}`
		: t('editor.review.reviewDetails'),
);
const declaration = computed(() => {
	const {isAnswered, text} = review.value.competingInterests;
	if (!isAnswered) {
		return '—';
	}
	return text
		? t('editor.review.competingInterests.hasCompetingInterests')
		: t('reviewer.submission.noCompetingInterests');
});
const latestStep = computed(() => getLatestStep(reviewAssignment.value, t));

function reload() {
	return Promise.all([fetchAssignment(), fetchReview()]);
}

async function start() {
	await Promise.all([fetchSubmission(), reload()]);
	if (isReady.value && can('markAsViewed')) {
		const {fetch, isSuccess} = useFetch(useUrl(`${path}/view`).apiUrl, {
			method: 'POST',
			// It can be read all the same.
			onError: () => true,
		});
		await fetch();
		if (isSuccess.value) {
			fetchAssignment();
			props.onChange();
		}
	}
}
start();

/** Why the review cannot be confirmed yet */
const confirmObstacle = computed(() => {
	const {submittedAt, isConfirmed, can} = reviewAssignment.value;
	if (isConfirmed || !can.update) {
		return null;
	}
	if (!submittedAt || lacksAnswer(review.value.form)) {
		return t('editor.review.confirmReview.incomplete');
	}
	return !review.value.recommendation && review.value.recommendations.length
		? t('editor.review.confirmReview.missingRecommendation')
		: null;
});

function confirm() {
	confirmRequest({
		title: t('editor.review.confirmReview.title'),
		message: [
			reviewAssignment.value.isReviewPubliclyVisible &&
				t('editor.review.confirmReview.message.publiclyVisible'),
			t('editor.review.confirmReview.message'),
		]
			.filter(Boolean)
			.join(' '),
		path: `${path}/confirm`,
		method: 'POST',
		confirmLabel: t('editor.review.markAsComplete'),
		modalStyle: 'primary',
		onDone: () => {
			notify(t('editor.review.confirmReview.success'), 'success');
			props.onChange();
			return reload();
		},
	});
}

function editReview() {
	const openForm = () =>
		openSideModal(ReviewEditModal, {
			submission: submission.value,
			reviewAssignment: reviewAssignment.value,
			review: review.value,
			onFilesClosed: reloadFiles,
			onSaved: () => {
				props.onChange();
				return reload();
			},
		});

	const {submittedAt} = reviewAssignment.value;
	const reviewerName = escapeHtml(getReviewerName(reviewAssignment.value, t));

	openDialog({
		title: submittedAt
			? t('editor.review.modifyReview.confirmTitle')
			: t('editor.review.submitForReviewer.confirmTitle'),
		message: submittedAt
			? t('editor.review.modifyReview.confirmMessage', {reviewerName})
			: t('editor.review.submitForReviewer.confirmMessage', {reviewerName}),
		modalStyle: 'primary',
		actions: [
			{
				label: t('editor.review.modifyReview'),
				isPrimary: true,
				callback: (close) => {
					close();
					openForm();
				},
			},
			{
				label: t('common.cancel'),
				isWarnable: true,
				callback: (close) => close(),
			},
		],
	});
}

const ratingBody = ref(null);
const {
	fetch: sendRating,
	isLoading: isRating,
	isSuccess: isRated,
} = useFetch(useUrl(`${path}/rating`).apiUrl, {
	method: 'PUT',
	body: ratingBody,
});

async function rate(rating) {
	ratingBody.value = {rating};
	await sendRating();
	if (isRated.value) {
		notify(t('editor.review.reviewerRating.saved'), 'success');
		props.onChange();
	}
	await fetchAssignment();
}

const exportOptions = [
	{label: t('editor.review.authorOnly'), query: {forAuthor: 1}},
	{label: t('editor.review.allSections'), query: {}},
].flatMap(({label, query}) =>
	['pdf', 'xml'].map((format) => ({
		label: `${label} (${format.toUpperCase()})`,
		name: query.forAuthor ? `${format}ForAuthor` : format,
		format,
		query,
	})),
);

function download(chosen) {
	const {format, query} = exportOptions.find(({name}) => name === chosen);
	const url = useUrl(`${path}/export`, {format, ...query}).apiUrl.value;
	window.location.assign(url);
}
</script>
