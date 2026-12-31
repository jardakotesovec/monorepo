import {computed, ref, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import {structuredErrors, useForm} from '@/composables/useForm';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {toRequestValues} from '@/components/Form/formHelpers';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {getPresentRoles} from '@/managers/UserAccessManager/userRoles.js';
import {useSessionStore} from '@/stores/sessionStore';
import {createRow, findMissing, toOffers} from './offeredRoles.js';
import {useInvitationForms} from './useInvitationForms.js';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
/** The server decides about the rest. It also takes `name@localhost`. */
const SENDABLE = /^\S+@[^\s@]+$/;

/**
 * Inviting somebody to roles: search, details and roles, email
 *
 * The roles that a user has already are changed at once, new ones need the
 * invitation. Nothing is kept on the server before it is sent.
 */
export const useUserInvitationPageStore = defineComponentStore(
	'userInvitationPage',
	({invitationId, userId}) => {
		const extender = useExtender();
		const {t} = useLocalize();
		const {openDialog} = useModal();
		const {confirmRequest} = useConfirmedRequest();
		const route = useRoute();
		const router = useRouter();
		const {context: journal} = useSessionStore();
		const {buildPersonForm, buildEmailForm, applyTemplate} =
			useInvitationForms();

		const isMastheadByRole = journal.features.enrollmentMasthead;
		const userGroups = ref([]);
		/** The person, if they have a role in the journal */
		const user = ref(null);
		const rows = ref([]);

		const personFunctions = useForm();
		const {form: personForm, set: setPersonForm} = personFunctions;
		const emailFunctions = useForm();
		const {form: emailForm, set: setEmailForm} = emailFunctions;
		let isEmailFormBuilt = false;
		watch(
			() => emailFunctions.getField('template')?.value,
			(key, previous) => previous && applyTemplate(emailFunctions, key),
		);

		/**
		 * Steps
		 */
		const fns = extender.addFns({
			getSteps: () =>
				[
					!invitationId &&
						!userId && {
							id: 'searchUser',
							name: t('userInvitation.searchUser.stepName'),
							getTitle: (params) =>
								t('userInvitation.searchUser.stepLabel', params),
							description: t('userInvitation.searchUser.stepDescription'),
							nextLabel: t('userInvitation.searchUser.nextButtonLabel'),
							component: 'UserInvitationSearchStep',
							complete: search,
						},
					{
						id: 'userDetails',
						name: t('userInvitation.enterDetails.stepName'),
						getTitle: (params) =>
							t('userInvitation.enterDetails.stepLabel', params),
						description: t('userInvitation.enterDetails.stepDescription'),
						nextLabel: t('userInvitation.enterDetails.nextButtonLabel'),
						component: 'UserInvitationDetailsStep',
						complete: completeDetails,
					},
					{
						id: 'userInvited',
						name: t('userInvitation.sendMail.stepName'),
						getTitle: (params) =>
							t('userInvitation.sendMail.stepLabel', params),
						description: t('userInvitation.sendMail.stepDescription'),
						nextLabel: t('userInvitation.sendMail.nextButtonLabel'),
						component: 'UserInvitationEmailStep',
						complete: send,
					},
				].filter(Boolean),
		});
		const steps = computed(() => fns.getSteps());
		const startedSteps = ref([]);
		const currentStepId = ref(steps.value[0].id);
		const currentIndex = computed(() =>
			steps.value.findIndex(({id}) => id === currentStepId.value),
		);
		const currentStep = computed(() => steps.value[currentIndex.value]);
		const isOnFirstStep = computed(() => currentIndex.value === 0);
		const isBusy = ref(false);

		/** The step is in the address too, so that the browser can go back to it. */
		function openStep(id) {
			startedSteps.value = [...new Set([...startedSteps.value, id])];
			currentStepId.value = id;
			if (route.hash !== `#${id}`) {
				router.push({hash: `#${id}`});
			}
		}

		watch(
			() => route.hash,
			(hash) => {
				const id = hash.slice(1) || steps.value[0].id;
				if (startedSteps.value.includes(id)) {
					currentStepId.value = id;
				}
			},
		);

		function openPreviousStep() {
			openStep(steps.value[currentIndex.value - 1].id);
		}

		async function openNextStep() {
			errors.value = {};
			errorMessage.value = null;
			isBusy.value = true;
			const isComplete = await currentStep.value.complete();
			isBusy.value = false;
			const next = steps.value[currentIndex.value + 1];
			if (isComplete && next) {
				openStep(next.id);
			}
		}

		const canContinue = computed(
			() =>
				currentStepId.value !== 'userDetails' ||
				(!user.value?.isDisabled && rows.value.length > 0),
		);

		/**
		 * Errors, by the names that the API uses
		 */
		const errors = ref({});
		const errorMessage = ref(null);
		const hasErrors = computed(
			() => !!errorMessage.value || Object.keys(errors.value).length > 0,
		);

		function showErrors(found) {
			errors.value = found;
			const {message, ...others} = structuredErrors(found);
			errorMessage.value = others.userId?.[0] ?? null;
			personForm.value.errors = others;
			emailForm.value.errors = message ?? {};
			openStep(message ? 'userInvited' : 'userDetails');
		}

		/**
		 * Whom to invite
		 */
		const searchPhrase = ref('');
		const searchResult = ref(null);

		async function search() {
			const phrase = searchPhrase.value.trim();
			if (!phrase) {
				errorMessage.value = t('invitation.searchForm.emptyError');
				return false;
			}

			const {data, fetch} = useFetch(useUrl('users').apiUrl, {
				query: {identifier: phrase},
			});
			await fetch();
			if (!data.value) {
				return false;
			}

			const [found] = data.value.data;
			searchResult.value = found ? 'found' : 'notFound';
			user.value = found ?? null;
			rows.value = found?.isDisabled ? [] : [createNewRow()];
			startPersonForm(EMAIL.test(phrase) ? {email: phrase} : {});
			return true;
		}

		function startPersonForm(values) {
			buildPersonForm(personFunctions, values);
		}

		/** There is no such user, e.g. one that was merged into another, or no such invitation. */
		let isUnknown = false;
		const onError = ({status}) => (isUnknown = status === 404);

		async function loadUser(id = user.value.id) {
			const {data, fetch} = useFetch(useUrl(`users/${id}`).apiUrl, {onError});
			await fetch();
			user.value = data.value?.data ?? user.value;
		}

		const recipient = computed(() =>
			user.value
				? `${user.value.name} <${user.value.email}>`
				: personValues.value.email,
		);

		/**
		 * New roles
		 */
		function createNewRow() {
			return createRow({startDate: today()});
		}

		function changeRow(index, changes) {
			rows.value[index] = {...rows.value[index], ...changes};
			Object.keys(changes).forEach(
				(field) => delete errors.value[`userGroups.${index}.${field}`],
			);
		}

		function addRow() {
			rows.value.push(createNewRow());
		}

		function removeRow(index) {
			rows.value.splice(index, 1);
			errors.value = {};
		}

		// Somebody who has no role yet needs one in the invitation.
		const canRemoveRow = computed(() => !!userId || rows.value.length > 1);
		const canAddRow = computed(() => !user.value?.isDisabled);

		/**
		 * Roles that the user has
		 */
		const mastheadKey = ref(0);

		function setMasthead(role, isOnMasthead) {
			confirmRequest({
				title: t('user.masthead.update.title'),
				message: t('user.masthead.update.message'),
				path: `users/${user.value.id}/roles/${role.id}`,
				method: 'PATCH',
				body: {isOnMasthead},
				confirmLabel: t('common.confirm'),
				modalStyle: 'primary',
				onDone: () => loadUser(),
				// The field goes back to what is saved.
				onClosed: () => mastheadKey.value++,
			});
		}

		function removeRole(role) {
			if (getPresentRoles(user.value).length < 2) {
				openDialog({
					title: t('invitation.role.removeRole.button'),
					message: t('user.removeRole.roleRemainMessage'),
					modalStyle: 'negative',
					actions: [{label: t('common.close'), callback: (close) => close()}],
				});
				return;
			}

			confirmRequest({
				title: t('invitation.role.removeRole.button'),
				message: t('user.removeRole.message'),
				path: `users/${user.value.id}/roles/${role.id}`,
				confirmLabel: t('invitation.role.removeRole.button'),
				onDone: () => loadUser(),
			});
		}

		/**
		 * Details
		 */
		const personValues = computed(() =>
			personForm.value.fields
				? toRequestValues(
						personForm.value.fields,
						personForm.value.supportedFormLocales,
					)
				: {},
		);

		async function completeDetails() {
			const errors = Object.fromEntries(
				findMissing(rows.value, userGroups.value, isMastheadByRole).map(
					(name) => [name, [t('validator.required')]],
				),
			);
			const email = personValues.value.email?.trim();
			if (!user.value && !SENDABLE.test(email ?? '')) {
				errors.email = [email ? t('validator.email') : t('validator.required')];
			}
			if (Object.keys(errors).length) {
				showErrors(errors);
				return false;
			}
			personForm.value.errors = {};

			if (!isEmailFormBuilt) {
				isEmailFormBuilt = await buildEmailForm(emailFunctions);
			}
			return isEmailFormBuilt;
		}

		/**
		 * Sending
		 */
		let isSent = false;
		const isMissing = ref(false);
		let replaced = null;

		async function send() {
			const {subject, body} = toRequestValues(emailForm.value.fields);
			const {data, fetch, validationError} = useFetch(
				useUrl('invitations').apiUrl,
				{
					method: 'POST',
					body: {
						...(user.value ? {userId: user.value.id} : personValues.value),
						userGroups: toOffers(
							rows.value,
							userGroups.value,
							isMastheadByRole,
						),
						message: {subject, body},
					},
					expectValidationError: true,
				},
			);
			await fetch();
			if (validationError.value) {
				showErrors(validationError.value.errors);
				return false;
			}
			if (!data.value) {
				return false;
			}

			await cancelReplaced(data.value.data);
			isSent = true;
			openDialog({
				title: t('userInvitation.modal.title'),
				message: t('userInvitation.modal.message', {
					email: data.value.data.email,
				}),
				modalStyle: 'success',
				actions: [
					{
						label: t('userInvitation.modal.button'),
						callback: (close) => close(),
					},
				],
				close: openList,
			});
			return true;
		}

		/** The new invitation takes the place of the old one, unless it went to another address. */
		async function cancelReplaced({email}) {
			if (!replaced || replaced.email.toLowerCase() === email.toLowerCase()) {
				return;
			}
			await useFetch(useUrl(`invitations/${replaced.id}/cancel`).apiUrl, {
				method: 'POST',
			}).fetch();
		}

		function openList() {
			router.push({name: 'settings.access'});
		}

		/**
		 * Start
		 */
		const isReady = ref(false);
		let savedState = '';

		function getState() {
			const valuesOf = (form) =>
				(form.value.fields ?? []).map(({name, value}) => [name, value]);

			return JSON.stringify([
				searchPhrase.value,
				rows.value,
				valuesOf(personForm),
			]);
		}

		function hasChanges() {
			return isReady.value && !isSent && getState() !== savedState;
		}

		async function start() {
			const {data, fetch} = useFetch(useUrl('userGroups').apiUrl);
			await fetch();
			userGroups.value = data.value?.data ?? [];

			if (userId) {
				await loadUser(userId);
				isMissing.value = !user.value;
			} else if (invitationId) {
				await loadInvitation();
			}
			if (isUnknown) {
				// The address stays, as with any other that leads nowhere.
				return router.replace({
					name: 'notFound',
					params: {path: route.path.slice(1).split('/')},
				});
			}
			if (isMissing.value) {
				return;
			}

			startedSteps.value = [currentStepId.value];
			if (route.hash) {
				await router.replace({hash: ''});
			}
			savedState = getState();
			isReady.value = true;
		}

		async function loadInvitation() {
			const {data, fetch} = useFetch(
				useUrl(`invitations/${invitationId}`).apiUrl,
				{onError},
			);
			await fetch();
			const invitation = data.value?.data;
			if (invitation?.status !== 'pending') {
				isMissing.value = true;
				return;
			}

			replaced = invitation;
			if (invitation.userId) {
				await loadUser(invitation.userId);
			}
			startPersonForm(invitation);
			rows.value = invitation.roles.map(createRow);
		}
		start();

		const pageTitle = computed(() => {
			if (userId) {
				return t('grid.user.edit');
			}
			return invitationId
				? t('userInvitation.edit.title')
				: t('invitation.wizard.pageTitle');
		});
		const pageDescription = computed(() =>
			userId && user.value
				? t('invitation.wizard.viewPageTitleDescription', {
						name: user.value.name,
					})
				: t('invitation.wizard.pageTitleDescription'),
		);

		return {
			isReady,
			isMissing,
			isBusy,
			pageTitle,
			pageDescription,

			steps,
			startedSteps,
			currentStep,
			isOnFirstStep,
			canContinue,
			openStep,
			openPreviousStep,
			openNextStep,
			cancel: openList,
			hasChanges,

			errors,
			errorMessage,
			hasErrors,

			searchPhrase,
			searchResult,
			user,
			recipient,
			personForm,
			setPersonForm,
			emailForm,
			setEmailForm,

			isMastheadByRole,
			userGroups,
			rows,
			changeRow,
			addRow,
			removeRow,
			canAddRow,
			canRemoveRow,
			mastheadKey,
			setMasthead,
			removeRole,

			extender,
		};
	},
);

/** The day where the user is, not in Greenwich. */
function today() {
	const now = new Date();
	return [now.getFullYear(), now.getMonth() + 1, now.getDate()]
		.map((part) => String(part).padStart(2, '0'))
		.join('-');
}
