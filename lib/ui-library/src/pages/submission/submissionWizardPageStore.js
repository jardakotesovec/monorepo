import {computed, onScopeDispose, ref, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useDate} from '@/composables/useDate';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {getLanguageName} from '@/utils/languages';
import {loadData} from '@/utils/loadData.js';
import {sendForm} from '@/utils/sendForm.js';
import {useSubmissionWizardConfig} from './useSubmissionWizardConfig.js';
import {useWizardAutosave} from './useWizardAutosave.js';
import {
	addLocaleField,
	addSectionField,
	hasSectionChoice,
} from './wizardForms.js';
import {withoutProperties} from './problems.js';

const pick = (object, names) =>
	Object.fromEntries(
		Object.entries(object).filter(([name]) =>
			names.some((property) => property.split('.')[0] === name),
		),
	);
const omit = (object, names) =>
	Object.fromEntries(
		Object.entries(object ?? {}).filter(([name]) => !names.includes(name)),
	);

/**
 * A draft on its way to the journal. The step that is open is in the address,
 * and what is typed is saved a moment later, see useWizardAutosave().
 *
 * The page has a copy of the submission and its version with all changes, also
 * those that have not arrived yet. The forms of a step start with it.
 */
export const useSubmissionWizardPageStore = defineComponentStore(
	'submissionWizardPage',
	({submissionId}) => {
		const {t, localize} = useLocalize();
		const {relativeStringTimeFromNow} = useDate();
		const {openDialog} = useModal();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const route = useRoute();
		const router = useRouter();
		const session = useSessionStore();
		const submissionViews = useSubmissionViewsStore();
		const extender = useExtender();
		const fns = extender.addFns(useSubmissionWizardConfig());

		const path = `submissions/${submissionId}`;
		const publicationPath = computed(
			() => `${path}/publications/${submission.value.currentPublication.id}`,
		);

		/** loading, draft, submitted, cancelled or missing */
		const state = ref('loading');
		const submission = ref(null);
		const publication = ref(null);
		const wizard = ref(null);
		const citationsText = ref('');

		/**
		 * Saving
		 */
		const Targets = {
			submission: () => ({path, method: 'PATCH'}),
			publication: () => ({path: publicationPath.value, method: 'PATCH'}),
			citations: () => ({
				path: `${publicationPath.value}/citations`,
				method: 'PUT',
			}),
		};
		/** What the API did not take, by target, and why, by property as `title.en` */
		let refusedValues = {};
		const refused = ref({});

		const autosave = useWizardAutosave({
			key: `submitAutosaves${submissionId}`,
			getTarget: (name) => Targets[name](),
			onSaved: (name, data) => {
				if (name !== 'citations') {
					take(name, data);
				}
			},
			onRefused: (name, {errors = {}}, body) => {
				refusedValues[name] = {
					...refusedValues[name],
					...pick(body, Object.keys(errors)),
				};
				refused.value = {...refused.value, ...errors};
			},
		});

		/** What comes from the API. What it does not know yet stays. */
		function take(name, data) {
			const copy = {submission, publication}[name];
			copy.value = {
				...data,
				...refusedValues[name],
				...autosave.getWaiting(name),
			};
		}

		function save(target, changes) {
			const names = Object.keys(changes);
			// Whether it is right now is found out when it is saved, or on the last step.
			refused.value = Object.fromEntries(
				Object.entries(refused.value).filter(
					([property]) => !names.includes(property.split('.')[0]),
				),
			);
			refusedValues[target] = omit(refusedValues[target], names);
			wizard.value.problems = withoutProperties(
				wizard.value.problems,
				target === 'citations' ? ['citations'] : names,
			);

			if (target === 'citations') {
				citationsText.value = changes.text;
			} else {
				const copy = {submission, publication}[target];
				copy.value = {...copy.value, ...changes};
			}
			autosave.save(target, changes);
		}

		// "Last saved a minute ago" has to grow old.
		const now = ref(Date.now());
		const clock = setInterval(() => (now.value = Date.now()), 10000);
		onScopeDispose(() => clearInterval(clock));
		const saveStatus = computed(() => ({
			isSaving: autosave.status.value === 'saving',
			isDisconnected: ['failed', 'forbidden'].includes(autosave.status.value),
			message:
				{
					saving: t('common.saving'),
					failed: t('common.reconnecting'),
					forbidden: t('common.disconnected'),
				}[autosave.status.value] ??
				(autosave.lastSaved.value && now.value
					? t('common.lastSaved', {
							// Without the second it would say "in 0 seconds".
							when: relativeStringTimeFromNow(autosave.lastSaved.value - 1000),
						})
					: ''),
		}));

		/**
		 * Loading
		 */
		async function load() {
			const request = useFetch(useUrl(path).apiUrl, {
				onError: ({status}) => [403, 404].includes(status),
			});
			await request.fetch();
			const fetched = request.data.value?.data;
			if (!fetched) {
				state.value = 'missing';
				return;
			}
			submission.value = fetched;
			if (!fetched.isDraft) {
				state.value = 'submitted';
				return;
			}
			if (!fetched.can.submit) {
				state.value = 'missing';
				return;
			}
			if (state.value === 'loading') {
				await autosave.restore();
			}
			await reload();
			if (wizard.value && publication.value) {
				state.value = 'draft';
			}
		}

		/** Also after a list has changed: the version knows its primary contact. */
		async function reload() {
			if (state.value === 'draft' && !(await autosave.flush())) {
				return;
			}
			const [loadedSubmission, loadedPublication, loadedWizard, citations] =
				await Promise.all([
					// load() has just fetched it.
					state.value === 'draft' ? loadData(path) : submission.value,
					loadData(publicationPath.value),
					loadData(`${path}/wizard`),
					state.value === 'draft'
						? null
						: loadData(`${publicationPath.value}/citations`),
				]);
			if (!loadedSubmission || !loadedPublication || !loadedWizard) {
				return;
			}
			take('submission', loadedSubmission);
			take('publication', loadedPublication);
			wizard.value = loadedWizard;
			if (citations) {
				citationsText.value = citations
					.map(({rawCitation}) => rawCitation)
					.join('\n');
			}
		}

		useDataChangedProvider(reload);
		load();

		/**
		 * Steps
		 */
		const steps = computed(() => wizard.value?.steps ?? []);
		/** By its name: with another section there can be other steps, see SubmissionStep in PHP. */
		const furthest = ref(null);
		const getIndex = (name) => steps.value.findIndex(({step}) => step === name);
		const currentStep = computed(() => {
			const wanted = [route.hash.slice(1), wizard.value?.step];
			return (
				wanted
					.map((name) => steps.value.find(({step}) => step === name))
					.find(Boolean) ?? steps.value[0]
			);
		});
		const currentIndex = computed(() => steps.value.indexOf(currentStep.value));
		const isOnLastStep = computed(
			() => currentIndex.value === steps.value.length - 1,
		);
		const startedSteps = computed(() =>
			steps.value
				.slice(0, Math.max(getIndex(furthest.value), currentIndex.value) + 1)
				.map(({step}) => step),
		);
		const title = computed(() =>
			currentStep.value
				? t('submission.wizard.titleWithStep', {step: currentStep.value.label})
				: t('submission.wizard.title'),
		);

		watch(
			currentIndex,
			(index) => {
				const reached = getIndex(furthest.value ?? wizard.value?.step);
				furthest.value = steps.value[Math.max(reached, index)]?.step ?? null;
			},
			{flush: 'sync'},
		);
		const openedStep = computed(
			() => state.value === 'draft' && currentStep.value?.step,
		);
		watch(openedStep, (step, previousStep) => {
			if (step === 'review' && !previousStep) {
				// What is missing was loaded with the page.
				isChecked.value = true;
			} else if (step === 'review') {
				check();
			} else {
				autosave.flush();
			}
		});
		// The router sets the title of the window when the address has changed.
		const windowTitle = computed(
			() =>
				({
					draft: title.value,
					submitted: t('submission.submit.submissionComplete'),
				})[state.value],
		);
		watch([windowTitle, () => route.fullPath], ([text]) => {
			if (text && route.name === 'submission') {
				document.title = [text, session.owner.name].join(' | ');
			}
		});

		function openStep(step) {
			return router.push({query: route.query, hash: `#${step}`});
		}

		function openNextStep() {
			return isOnLastStep.value
				? submit()
				: openStep(steps.value[currentIndex.value + 1].step);
		}

		const sections = computed(() =>
			currentStep.value && publication.value
				? fns.getStepSections({
						step: currentStep.value.step,
						submission: submission.value,
						publication: publication.value,
						wizard: wizard.value,
					})
				: [],
		);

		/**
		 * What is missing. The author hears of it on the last step, and from then on in the fields.
		 */
		const isChecking = ref(false);
		const isChecked = ref(false);
		const problems = computed(() => [
			...Object.entries(refused.value).flatMap(([property, messages]) => {
				const [name, locale = null] = property.split('.');
				return messages.map((message) => ({property: name, locale, message}));
			}),
			...(isChecked.value ? wizard.value.problems : []).filter(
				({property, locale}) =>
					!refused.value[locale ? `${property}.${locale}` : property],
			),
		]);

		async function check() {
			isChecking.value = true;
			const isSaved = await autosave.flush();
			const checked = isSaved && (await loadData(`${path}/wizard`));
			if (checked) {
				wizard.value = checked;
				isChecked.value = true;
			}
			isChecking.value = false;
		}

		function getProblems(name, locale = null) {
			return problems.value
				.filter(
					(problem) => problem.property === name && problem.locale === locale,
				)
				.map(({message}) => message);
		}

		/**
		 * Submitting
		 */
		const isCopyrightAgreed = ref(false);
		const canSubmit = computed(
			() =>
				isChecked.value &&
				!isChecking.value &&
				!saveStatus.value.isDisconnected &&
				!problems.value.length &&
				(!wizard.value.copyrightNotice || isCopyrightAgreed.value),
		);

		function submit() {
			openDialog({
				title: t('form.submit'),
				message: t('submission.wizard.confirmSubmit', {
					title: localize(publication.value.title, publication.value.locale),
					context: escapeHtml(session.journal.name),
				}),
				modalStyle: 'primary',
				actions: [
					{
						label: t('form.submit'),
						isPrimary: true,
						callback: async (close) => {
							const {data, validationError} = await sendForm(
								`${path}/submit`,
								'POST',
								wizard.value.copyrightNotice
									? {copyrightAgreed: isCopyrightAgreed.value}
									: {},
							);
							close();
							if (data) {
								submission.value = data;
								state.value = 'submitted';
								submissionViews.reload();
								router.replace({query: route.query});
							} else if (validationError) {
								check();
							} else {
								// It was submitted in another window, for example.
								load();
							}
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

		/**
		 * Leaving
		 */
		const isLeaving = ref(false);

		async function saveForLater() {
			isLeaving.value = true;
			const isSaved =
				(await autosave.flush()) &&
				(
					await sendForm(`${path}/saveForLater`, 'POST', {
						step: startedSteps.value.at(-1),
					})
				).data;
			isLeaving.value = false;
			if (isSaved) {
				return router.push({
					name: 'submission.saved',
					query: {id: submissionId},
				});
			}
			openDialog({
				title: t('common.disconnected'),
				message: t('submission.wizard.unableToSave'),
				modalStyle: 'negative',
				actions: [{label: t('common.ok'), callback: (close) => close()}],
			});
		}

		function cancelSubmission() {
			confirmRequest({
				title: t('submission.wizard.submissionCancel'),
				message: t('submission.wizard.cancel.confirmation'),
				path,
				confirmLabel: t('common.ok'),
				onDone: () => {
					autosave.discard();
					state.value = 'cancelled';
					submissionViews.reload();
					return router.push({name: 'submission.cancelled'});
				},
			});
		}

		/** What was chosen at the start: language and section */
		const canChooseSection = computed(
			() =>
				!!wizard.value &&
				hasSectionChoice(wizard.value.sections, publication.value.sectionId),
		);
		const canChangeStart = computed(
			() => canChooseSection.value || wizard.value?.locales.length > 1,
		);
		const startText = computed(() => {
			const section = escapeHtml(localize(submission.value?.section?.title));
			const language = escapeHtml(
				submission.value ? getLanguageName(submission.value.locale) : '',
			);
			const {locales = []} = wizard.value ?? {};
			if (canChooseSection.value && locales.length > 1) {
				return t('submission.wizard.submittingToSectionInLanguage', {
					section,
					language,
				});
			}
			if (canChooseSection.value) {
				return t('submission.wizard.submittingToSection', {section});
			}
			return locales.length > 1
				? t('submission.wizard.submittingInLanguage', {language})
				: '';
		});

		async function changeStart() {
			if (!(await autosave.flush())) {
				return;
			}
			openForm({
				id: 'submissionStart',
				title: t('submission.wizard.changeSubmission'),
				build: (form) => {
					form.initEmptyForm('submissionStart', {
						action: useUrl(path).apiUrl.value,
						method: 'PATCH',
					});
					form.addPage('default', {submitButton: {label: t('common.save')}});
					form.addGroup('default');
					addSectionField(form, wizard.value.sections, {
						present: publication.value.sectionId,
					});
					addLocaleField(form, wizard.value.locales, {
						value: submission.value.locale,
					});
				},
				onSaved: async () => {
					await reload();
					// The forms are in another language, and may ask for more.
					formsVersion.value++;
				},
			});
		}
		const formsVersion = ref(0);

		return {
			submissionId,
			state,
			submission,
			publication,
			wizard,
			citationsText,

			title,
			steps,
			sections,
			currentStep,
			startedSteps,
			isOnFirstStep: computed(() => currentIndex.value <= 0),
			isOnLastStep,
			formsVersion,
			openStep,
			openNextStep,
			openPreviousStep: () =>
				openStep(steps.value[currentIndex.value - 1].step),

			save,
			saveStatus,
			hasUnsaved: () =>
				state.value === 'draft' &&
				(autosave.hasWaiting() || !!Object.keys(refused.value).length),
			flush: autosave.flush,

			problems,
			getProblems,
			isChecking,
			isChecked,
			isCopyrightAgreed,
			canSubmit,
			getReviewPanels: (step) =>
				fns.getReviewPanels({
					step,
					submission: submission.value,
					publication: publication.value,
					wizard: wizard.value,
				}),

			isLeaving,
			saveForLater,
			cancelSubmission,
			canChangeStart,
			startText,
			changeStart,

			/** For plugins */
			extender,
		};
	},
);
