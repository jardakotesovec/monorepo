import {computed, reactive, ref, watch} from 'vue';
import {useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import PreviousReviewModal from './PreviousReviewModal.vue';

const tabId = (step) => `review-step-${step}`;

/** A review of the user: the request, the guidelines, the review and the thanks, in four steps */
export const useReviewerSubmissionPageStore = defineComponentStore(
	'reviewerSubmissionPage',
	(props) => {
		const extender = useExtender();
		const router = useRouter();
		const submissionViews = useSubmissionViewsStore();
		const {t, localize} = useLocalize();
		const {openDialog, openSideModal} = useModal();

		/** From `me/reviewAssignments/{id}`, null if there is none */
		const review = ref(null);
		/** From `submissions/{id}`, for the files and discussions */
		const submission = ref(null);
		const isLoading = ref(true);
		const activeStep = ref(1);
		/** The ids of the forms with changes that were not saved */
		const changedForms = reactive(new Set());

		const path = computed(() => `me/reviewAssignments/${review.value?.id}`);

		async function load(path) {
			const {data, fetch} = useFetch(useUrl(path).apiUrl, {
				// The page says that there is no such review.
				onError: () => true,
			});
			await fetch();
			return data.value?.data ?? null;
		}

		async function findReviewId() {
			const reviews = await load(
				`me/reviewAssignments?submissionId=${encodeURIComponent(props.submissionId)}`,
			);
			return reviews?.[0]?.id;
		}

		async function start() {
			isLoading.value = true;
			changedForms.clear();
			const id = props.reviewId ?? (await findReviewId());
			const found = id
				? await load(`me/reviewAssignments/${encodeURIComponent(id)}`)
				: null;
			review.value =
				found?.submissionId === Number(props.submissionId) ? found : null;
			submission.value =
				review.value && review.value.status !== 'declined'
					? await load(`submissions/${review.value.submissionId}`)
					: null;
			// The address can ask for one that is open already.
			activeStep.value = Math.min(
				Math.max(props.step ?? Infinity, 1),
				furthestStep.value,
			);
			isLoading.value = false;
		}
		watch([() => props.submissionId, () => props.reviewId], start, {
			immediate: true,
		});

		const furthestStep = computed(() =>
			review.value?.submittedAt ? 4 : Math.min(review.value?.step ?? 1, 3),
		);
		/** The submission has moved on without this review. */
		const isUnfinished = computed(() => {
			const {submittedAt, can} = review.value;
			return !submittedAt && !can.respond && !can.write;
		});

		const {getSteps} = extender.addFns({
			getSteps: () => [
				{
					step: 1,
					label: t('reviewer.reviewSteps.request'),
					component: 'ReviewStepRequest',
				},
				{
					step: 2,
					label: t('reviewer.reviewSteps.guidelines'),
					component: 'ReviewStepGuidelines',
				},
				{
					step: 3,
					label: t('reviewer.reviewSteps.download'),
					component: 'ReviewStepReview',
				},
				{
					step: 4,
					label: t('reviewer.reviewSteps.completion'),
					component: 'ReviewStepCompletion',
				},
			],
		});
		const steps = computed(() =>
			getSteps({review: review.value}).map((item) => ({
				...item,
				id: tabId(item.step),
				isDisabled: item.step > furthestStep.value,
			})),
		);

		/** Takes over what the API answered, and goes to a step. */
		function update(changed, step) {
			review.value = changed;
			activeStep.value = Math.min(step, furthestStep.value);
			window.scrollTo({top: 0});
			submissionViews.reload();
		}

		/** Saves something of the review, for forms */
		async function save(body) {
			const {data, validationError, fetch} = useFetch(
				useUrl(`${path.value}/draft`).apiUrl,
				{method: 'PATCH', body, expectValidationError: true},
			);
			await fetch();
			return {data: data.value?.data, validationError: validationError.value};
		}

		function setChanged(formId, isChanged) {
			if (isChanged) {
				changedForms.add(formId);
			} else {
				changedForms.delete(formId);
			}
		}

		/** Back to the list, where a declined review has moved */
		function leaveDeclined() {
			changedForms.clear();
			submissionViews.reload();
			return openAssignments();
		}

		function openAssignments() {
			return router.push({name: 'dashboard.reviewAssignments'});
		}

		function openPreviousReview({id}) {
			openSideModal(PreviousReviewModal, {reviewId: id});
		}

		function openText(title, message) {
			openDialog({
				title,
				message,
				actions: [{label: t('common.close'), callback: (close) => close()}],
			});
		}

		return {
			review,
			submission,
			isLoading,
			isUnfinished,
			steps,
			activeTab: computed(() => tabId(activeStep.value)),
			setActiveTab: (id) =>
				(activeStep.value = steps.value.find((step) => step.id === id).step),
			goTo: (step) => (activeStep.value = step),
			guidelines: computed(() => localize(review.value?.guidelines)),

			path,
			save,
			update,
			changedForms,
			setChanged,

			leaveDeclined,
			openAssignments,
			openPreviousReview,
			openText,
			extender,
		};
	},
);
