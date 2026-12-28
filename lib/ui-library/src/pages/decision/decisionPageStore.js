import {computed, reactive, ref} from 'vue';
import {useRouter} from 'vue-router';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {sendForm} from '@/utils/sendForm';
import {
	createInput,
	getMissing,
	getReturnPath,
	groupErrors,
	toDecisionRequest,
} from './decisionSteps.js';
import {useDecisionPageConfig} from './useDecisionPageConfig.js';

/** A decision that an editor is about to take, with its letters and files */
export const useDecisionPageStore = defineComponentStore(
	'decisionPage',
	({submissionId, decisionType, reviewRoundId, ret}) => {
		const {t} = useLocalize();
		const {openDialog} = useModal();
		const router = useRouter();
		const submissionViews = useSubmissionViewsStore();
		const extender = useExtender();
		const fns = extender.addFns(useDecisionPageConfig());

		const path = `submissions/${submissionId}`;
		/** Why it cannot be taken, e.g. because another editor was faster */
		const obstacle = ref('');
		const {
			data,
			isLoading,
			fetch: fetchDecision,
		} = useFetch(useUrl(`${path}/possibleDecisions/${decisionType}`).apiUrl, {
			query: reviewRoundId ? {reviewRoundId} : {},
			onError: ({status, data}) => {
				obstacle.value = {
					403: data?.detail,
					404: t('editor.submission.workflowDecision.typeInvalid'),
					409: data?.detail,
				}[status];
				return !!obstacle.value;
			},
		});
		const submission = ref(null);
		const decision = computed(() => data.value?.data ?? null);
		const input = reactive(createInput({letters: {}}));
		let initial = '';

		/** Who may not see the submission learns only that. */
		const {data: found, fetch: fetchSubmission} = useFetch(
			useUrl(path).apiUrl,
			{
				onError: ({status}) => {
					refusal.value = {
						403: t('user.authorization.roleBasedAccessDenied'),
						404: t('api.404.resourceNotFound'),
					}[status];
					return !!refusal.value;
				},
			},
		);
		const refusal = ref('');

		async function load() {
			await Promise.all([fetchSubmission(), fetchDecision()]);
			submission.value = found.value?.data ?? null;
			if (!decision.value || !submission.value) {
				return;
			}
			const {currentLocale, primaryLocale} = pkp.context;
			Object.assign(
				input,
				createInput(decision.value, [currentLocale, primaryLocale]),
			);
			initial = JSON.stringify(input);
			startedSteps.value = [];
			openStep(steps.value[0]?.id);
		}

		/** The steps, one after the other */
		const steps = computed(() =>
			decision.value
				? fns.getSteps({
						decision: decision.value,
						submission: submission.value,
					})
				: [],
		);
		const currentStepId = ref(null);
		const startedSteps = ref([]);
		const currentIndex = computed(() =>
			steps.value.findIndex(({id}) => id === currentStepId.value),
		);
		const currentStep = computed(() => steps.value[currentIndex.value]);
		const isOnLastStep = computed(
			() => currentIndex.value >= steps.value.length - 1,
		);

		function openStep(id) {
			currentStepId.value = id;
			if (id && !startedSteps.value.includes(id)) {
				startedSteps.value = [...startedSteps.value, id];
			}
		}
		const openPreviousStep = () =>
			openStep(steps.value[currentIndex.value - 1].id);
		const openNextStep = () =>
			isOnLastStep.value
				? record()
				: openStep(steps.value[currentIndex.value + 1].id);

		const isSkipped = (id) => input.skippedIds.includes(id);
		/** What was written is still there when the email is wanted after all. */
		function toggleSkipped(id) {
			if (isSkipped(id)) {
				input.skippedIds = input.skippedIds.filter((other) => other !== id);
				return;
			}
			input.skippedIds.push(id);
			delete errors.value[id];
			if (!isOnLastStep.value) {
				openNextStep();
			}
		}

		/** By step and field, see groupErrors() */
		const errors = ref({});
		const stepsWithErrors = computed(() =>
			steps.value.filter(({id}) => errors.value[id]),
		);
		/** Errors that belong to no step */
		const otherErrors = computed(() =>
			Object.entries(errors.value)
				.filter(([id]) => !steps.value.some((step) => step.id === id))
				.flatMap(([, fields]) => Object.values(fields).flat()),
		);

		/** An error is gone as soon as somebody works on it. */
		function changeMessage(id, message) {
			const before = input.messages[id];
			input.messages[id] = message;

			const left = Object.entries(errors.value[id] ?? {}).filter(
				([field]) => message[field] === before[field],
			);
			if (left.length) {
				errors.value[id] = Object.fromEntries(left);
			} else {
				delete errors.value[id];
			}
		}
		function changeInput(id, changes) {
			Object.assign(input, changes);
			delete errors.value[id];
		}

		const isRecording = ref(false);
		const isRecorded = ref(false);

		async function record() {
			errors.value = Object.fromEntries(
				Object.entries(getMissing(input)).map(([id, fields]) => [
					id,
					Object.fromEntries(
						fields.map((field) => [field, [t('validator.required')]]),
					),
				]),
			);
			if (Object.keys(errors.value).length) {
				return;
			}

			isRecording.value = true;
			const {data: recorded, validationError} = await sendForm(
				`${path}/decisions`,
				'POST',
				toDecisionRequest(decision.value, input),
			);
			isRecording.value = false;

			if (validationError) {
				errors.value = groupErrors(validationError.errors);
			} else if (recorded) {
				isRecorded.value = true;
				submissionViews.reload();
				showCompleted();
			}
		}

		/** The submission, there where the editor came from */
		const returnTo = getReturnPath(ret) ?? {
			name: 'dashboard.editorial',
			query: {workflowSubmissionId: submissionId},
		};
		const goBack = () => router.push(returnTo);

		function showCompleted() {
			const {label, description} = decision.value.completed;
			openDialog({
				title: label,
				message: description,
				modalStyle: 'success',
				close: goBack,
				actions: [
					{
						label: t('submission.list.viewSubmissionSummary'),
						isPrimary: true,
						callback: (close) => close(),
					},
				],
			});
		}

		/** With `Cancel` the question comes in any case, on other ways out only if something would be lost. */
		const isCancelling = ref(false);
		async function cancel() {
			isCancelling.value = true;
			await goBack();
			isCancelling.value = false;
		}
		const needsQuestion = () =>
			!isRecorded.value &&
			!!decision.value &&
			(isCancelling.value || JSON.stringify(input) !== initial);

		load();

		return {
			submission,
			decision,
			obstacle,
			refusal,
			isLoading,
			input,
			steps,
			currentStep,
			currentIndex,
			isOnLastStep,
			startedSteps,
			openStep,
			openPreviousStep,
			openNextStep,
			isSkipped,
			toggleSkipped,
			errors,
			stepsWithErrors,
			otherErrors,
			changeMessage,
			changeInput,
			isRecording,
			isRecorded,
			returnTo,
			goBack,
			cancel,
			needsQuestion,
			extender,
		};
	},
);
