import {useFetch} from '@/composables/useFetch';
import {escapeHtml} from '@/utils/html';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {usePersonFields} from '@/composables/usePersonFields';
import {useUrl} from '@/composables/useUrl';
import {sendForm} from '@/utils/sendForm.js';
import {useSessionStore} from '@/stores/sessionStore';
import {hasReviews} from '@/utils/stages';
import SuggestUsernameButton from './SuggestUsernameButton.vue';
import {getPresentRoles} from './userRoles.js';

/** The form with which site administrators make and change the accounts of others. */
export function useUserAccountForm() {
	const {t, localize} = useLocalize();
	const {openDialog} = useModal();
	const session = useSessionStore();
	const {site} = session.user;
	const person = usePersonFields();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object|null} user - None for a new account
	 */
	async function buildAccountForm(form, user) {
		person.initPersonForm(form, 'userAccount', {
			customSubmit: ({repeated, ...values}) =>
				values.generatePassword || (values.password || '') === (repeated || '')
					? sendForm(
							user ? `users/${user.id}` : 'users',
							user ? 'PATCH' : 'POST',
							user ? toChanges(values) : toAccount(values),
						)
					: {
							validationError: {
								errors: {
									repeated: [t('user.register.form.passwordsDoNotMatch')],
								},
							},
						},
		});
		form.addPage('default', {submitButton: {label: t('common.save')}});

		form.addGroup('details', {label: t('grid.user.userDetails')});
		person.addNameFields(form, {groupId: 'details'});
		person.addPublicNameField(form, {groupId: 'details'});

		form.addGroup('account', {label: t('userAccess.account')});
		if (!user) {
			form.addFieldText('username', {
				groupId: 'account',
				label: t('user.username'),
				description: t('user.register.usernameRestriction'),
				isRequired: true,
				value: '',
			});
			form.addField('suggestion', {
				component: SuggestUsernameButton,
				groupId: 'account',
				isInert: true,
				label: t('userAccess.suggestUsername'),
				value: null,
				onSuggest: () => suggestUsername(form),
			});
		}
		form.addFieldText('email', {
			groupId: 'account',
			label: t('user.email'),
			inputType: 'email',
			isRequired: true,
			size: 'large',
			value: '',
		});
		if (!user) {
			form.addFieldOptions('generatePassword', 'checkbox', {
				groupId: 'account',
				label: t('grid.user.generatePassword'),
				options: [{value: true, label: t('userAccess.choosesPassword')}],
				value: false,
			});
		}
		form.addFieldText('password', {
			groupId: 'account',
			label: t('user.password'),
			description: user
				? t('user.profile.leavePasswordBlank')
				: t('user.register.form.passwordLengthRestriction', {
						length: site.minPasswordLength,
					}),
			inputType: 'password',
			isRequired: !user,
			autocomplete: 'new-password',
			...(!user && {showWhen: ['generatePassword', false]}),
			value: '',
		});
		form.addFieldText('repeated', {
			groupId: 'account',
			label: t('user.repeatPassword'),
			inputType: 'password',
			isRequired: !user,
			autocomplete: 'new-password',
			...(!user && {showWhen: ['generatePassword', false]}),
			value: '',
		});
		form.addFieldOptions('mustChangePassword', 'checkbox', {
			groupId: 'account',
			label: t('grid.user.mustChangePassword'),
			options: [
				{value: true, label: t('grid.user.mustChangePasswordDescription')},
			],
			...(!user && {showWhen: ['generatePassword', false]}),
			value: !user,
		});
		if (!user) {
			form.addFieldOptions('notify', 'checkbox', {
				groupId: 'account',
				label: t('grid.user.notifyUser'),
				options: [{value: true, label: t('grid.user.notifyUserDescription')}],
				showWhen: ['generatePassword', false],
				value: false,
			});
		}
		await addRoles(form, user);

		form.addGroup('more', {label: t('grid.user.moreDetails')});
		person.addPublicFields(form, {groupId: 'more'});
		person.addAddressFields(form, {groupId: 'more'});
		await person.addCountryField(form, {groupId: 'more'});
		person.addAffiliationField(form, {groupId: 'more'});
		if (hasReviews()) {
			person.addInterestsField(form, {groupId: 'more'});
		}
		person.addSignatureField(form, {groupId: 'more'});
		person.addLanguagesField(form, {groupId: 'more'});

		if (user) {
			const {interests, ...values} = user;
			form.setValues({
				...values,
				interests: toTerms(interests),
			});
		}
	}

	/** The roles in this journal, and with which of them the person is on its masthead */
	async function addRoles(form, user) {
		const {data, fetch} = useFetch(useUrl('userGroups').apiUrl);
		await fetch();
		const userGroups = data.value?.data ?? [];
		const present = user ? getPresentRoles(user) : [];
		const toOption = ({id, name}) => ({
			value: id,
			label: escapeHtml(localize(name)),
		});
		form.addGroup('roles', {label: t('grid.user.userRoles')});
		form.addFieldOptions('userGroupIds', 'checkbox', {
			groupId: 'roles',
			label: t('user.roles'),
			isRequired: true,
			options: userGroups.map(toOption),
			value: present.map(({userGroupId}) => userGroupId),
		});
		if (session.context.features.enrollmentMasthead) {
			const hidden = present
				.filter(({isOnMasthead}) => !isOnMasthead)
				.map(({userGroupId}) => userGroupId);
			// Reviewers are listed by what they did, not by choice.
			const listed = userGroups.filter(({role}) => role !== 'reviewer');
			form.addFieldOptions('mastheadUserGroupIds', 'checkbox', {
				groupId: 'roles',
				label: t('grid.user.userRoles.masthead'),
				options: listed.map(toOption),
				value: listed.map(({id}) => id).filter((id) => !hidden.includes(id)),
			});
		}
	}

	async function suggestUsername({getValue, setValue, removeFieldError}) {
		const nameOf = (part) => getValue(part)?.[site.primaryLocale] ?? '';
		if (!nameOf('givenName')) {
			openDialog({
				title: t('userAccess.suggestUsername'),
				message: t('user.profile.form.givenNameRequired'),
				modalStyle: 'negative',
				actions: [{label: t('common.ok'), callback: (close) => close()}],
			});
			return;
		}

		const {data, fetch} = useFetch(useUrl('users/usernameSuggestion').apiUrl, {
			query: {
				givenName: nameOf('givenName'),
				familyName: nameOf('familyName'),
			},
		});
		await fetch();
		if (data.value) {
			setValue('username', data.value.data.username);
			removeFieldError('username');
		}
	}

	return {buildAccountForm};
}

/** Words as the field for a vocabulary has them. */
export function toTerms(names) {
	return names.map((name) => ({value: {name}, label: name}));
}

/** The other way round. After saving, the field has the words themselves. */
export function toNames(terms) {
	return terms.map((term) => term.name ?? term);
}

/** What the API takes to change an account. The interests are those of a reviewer, which a server does not ask for. */
export function toChanges({
	password,
	interests,
	mastheadUserGroupIds,
	...values
}) {
	return {
		...values,
		// The boxes of roles that the person does not have mean nothing.
		...(mastheadUserGroupIds && {
			mastheadUserGroupIds: mastheadUserGroupIds.filter((id) =>
				values.userGroupIds.includes(id),
			),
		}),
		...(interests && {interests: toNames(interests)}),
		// Empty: it stays as it is.
		...(password && {password}),
	};
}

/** What the API takes for a new one. Without a password the person gets a link to choose one. */
export function toAccount({
	generatePassword,
	password,
	mustChangePassword,
	notify,
	...values
}) {
	return {
		...toChanges(values),
		...(!generatePassword && {password, mustChangePassword, notify}),
	};
}
