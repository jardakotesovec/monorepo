import {markRaw} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLetterFields} from '@/composables/useLetterFields';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {usePersonFields} from '@/composables/usePersonFields';
import {useUrl} from '@/composables/useUrl';
import SuggestUsernameButton from '@/managers/UserAccessManager/SuggestUsernameButton.vue';
import {toNames} from '@/managers/UserAccessManager/useUserAccountForm';
import {useSessionStore} from '@/stores/sessionStore';
import {addConditionFields, addDateFields} from '../reviewerRequestFields';

/** The two forms of the window to add a reviewer */
export function useAddReviewerForms({submissionId, reviewRoundId}) {
	const {t, localize} = useLocalize();
	const {notify} = useNotify();
	const {addLetterFields, toLetterRequest} = useLetterFields();
	const person = usePersonFields();
	const {features} = useSessionStore().context;
	/** Decided in the settings, for all reviewers. Whoever adds one learns that readers will see the name. */
	const isOnMasthead =
		features.enrollmentMasthead && features.enrollmentMastheadReviewers;

	/**
	 * To ask somebody to review
	 *
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} reviewer
	 * @param {Object} choices - From `newAssignment` of the round, for this reviewer
	 */
	function buildRequestForm(form, reviewer, choices) {
		form.initEmptyForm('reviewerRequest', {
			action: useUrl(`submissions/${submissionId}/reviewAssignments`).apiUrl
				.value,
			method: 'POST',
			toRequest: (values) => ({
				...toLetterRequest(values),
				reviewRoundId,
				reviewerId: reviewer.id,
			}),
		});
		form.addPage('default', {
			submitButton: {label: t('editor.submission.addReviewer')},
		});
		form.addGroup('letter', {
			label: t('editor.review.personalMessageToReviewer'),
		});
		addLetterFields(form, {
			letter: choices.letter,
			skipLabel: t('editor.review.skipEmail'),
			groupId: 'letter',
		});
		addDateFields(form, choices);
		addConditionFields(form, choices, {
			...choices,
			fileIds: choices.files.map(({id}) => id),
		});
	}

	/** The role that a new reviewer gets. Most journals have only one. */
	function getUserGroupOptions({userGroups}) {
		return userGroups.map(({id, name}) => ({value: id, label: localize(name)}));
	}

	/**
	 * To make an account for a new person
	 *
	 * @param {Object} form
	 * @param {Object} choices - From `newAssignment` of the round
	 * @param {Object|null} suggestion - Of the authors, of whom something is known already
	 */
	function buildCreateForm(form, choices, suggestion) {
		person.initPersonForm(form, 'reviewerCreate', {
			action: useUrl(`submissions/${submissionId}/reviewerCandidates`).apiUrl
				.value,
			method: 'POST',
			toRequest: ({interests, skipEmail, ...values}) => ({
				userGroupId: choices.userGroups[0]?.id,
				...values,
				interests: toNames(interests),
				notify: !skipEmail,
				reviewRoundId,
			}),
		});
		form.addPage('default', {
			submitButton: {label: t('editor.review.createReviewer')},
		});
		form.addGroup('default');

		if (choices.userGroups.length > 1) {
			form.addFieldSelect('userGroupId', {
				label: t('editor.review.userGroupSelect'),
				options: getUserGroupOptions(choices),
				isRequired: true,
				value: choices.userGroups[0].id,
			});
		}
		person.addNameFields(form);
		form.addFieldText('username', {
			label: t('user.username'),
			description: t('user.register.usernameRestriction'),
			isRequired: true,
			value: '',
		});
		form.addField('suggestion', {
			component: markRaw(SuggestUsernameButton),
			isInert: true,
			label: t('userAccess.suggestUsername'),
			value: null,
			onSuggest: () => suggestUsername(form),
		});
		form.addFieldText('email', {
			label: t('user.email'),
			inputType: 'email',
			isRequired: true,
			size: 'large',
			value: '',
		});
		person.addInterestsField(form);
		person.addAffiliationField(form);
		if (isOnMasthead) {
			form.addFieldHtml('masthead', {
				label: t('manager.setup.masthead'),
				description: t('invitation.masthead.show'),
				isInert: true,
			});
		}
		form.addFieldOptions('skipEmail', 'checkbox', {
			label: t('notification.notification'),
			options: [{value: true, label: t('editor.review.skipEmail')}],
			value: false,
		});

		if (suggestion) {
			const {givenName, familyName, affiliation, email} = suggestion;
			form.setValues({givenName, familyName, affiliation, email});
		}
	}

	async function suggestUsername({getValue, setValue, removeFieldError, form}) {
		const {primaryLocale} = form.value;
		const [givenName, familyName] = ['givenName', 'familyName'].map(
			(name) => getValue(name)?.[primaryLocale] ?? '',
		);
		if (!givenName) {
			notify(t('user.profile.form.givenNameRequired'), 'warning');
			return;
		}

		const {data, fetch} = useFetch(
			useUrl(
				`submissions/${submissionId}/reviewerCandidates/usernameSuggestion`,
			).apiUrl,
			{query: {givenName, familyName}},
		);
		await fetch();
		if (data.value) {
			setValue('username', data.value.data.username);
			removeFieldError('username');
		}
	}

	return {
		buildRequestForm,
		buildCreateForm,
		getUserGroupOptions,
		isOnMasthead,
	};
}
