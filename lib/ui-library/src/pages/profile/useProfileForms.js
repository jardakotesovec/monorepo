import {useFetch} from '@/composables/useFetch';
import {escapeHtml} from '@/utils/html';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {usePersonFields} from '@/composables/usePersonFields';
import {useUrl} from '@/composables/useUrl';
import {
	toNames,
	toTerms,
} from '@/managers/UserAccessManager/useUserAccountForm.js';
import {useSessionStore} from '@/stores/sessionStore';
import {hasReviews} from '@/utils/stages';
import {findRoleChanges} from './roleChanges.js';

const DELIVERIES = ['none', 'app', 'email', 'appAndEmail'];

/** The forms of the profile. `profile` is a ref with what the API says about the own account. */
export function useProfileForms(profile) {
	const {t, localize} = useLocalize();
	const {openDialog} = useModal();
	const person = usePersonFields();
	const session = useSessionStore();
	const {apiUrl: profileUrl} = useUrl('me/profile');

	function startForm(form, id, options = {}) {
		person.initPersonForm(form, id, {
			action: profileUrl.value,
			method: 'PATCH',
			...options,
		});
		form.addPage('default', {submitButton: {label: t('common.save')}});
		form.addGroup('default');
	}

	function buildIdentity(form) {
		startForm(form, 'identity');
		form.addFieldHtml('account', {
			value: '',
			label: t('user.username'),
			description: profile.value.username,
			isInert: true,
		});
		person.addNameFields(form);
		person.addPublicNameField(form);
		form.addFieldText('preferredAvatarInitials', {
			label: t('user.preferredAvatarInitials'),
			description: t('user.preferredAvatarInitials.description'),
			size: 'small',
			maxLength: 2,
			isUppercase: true,
			value: '',
		});
		form.setValues(profile.value);
	}

	async function buildContact(form) {
		startForm(form, 'contact');
		person.addSignatureField(form);
		person.addAddressFields(form);
		person.addAffiliationField(form);
		await person.addCountryField(form, {isRequired: true});
		person.addLanguagesField(form);
		form.setValues(profile.value);
	}

	/** The address stays as it is until somebody opens the link that is sent to the new one. */
	function buildEmail(form) {
		startForm(form, 'email', {
			action: useUrl('me/email').apiUrl.value,
			method: 'POST',
		});
		form.addFieldText('email', {
			label: t('account.newEmail'),
			description: t('account.changeEmail.description'),
			inputType: 'email',
			isRequired: true,
			value: '',
		});
		form.addFieldText('currentPassword', {
			label: t('user.profile.oldPassword'),
			inputType: 'password',
			isRequired: true,
			value: '',
		});
	}

	function buildPublic(form) {
		const {profileImageUrl} = profile.value;
		startForm(form, 'public', {
			customSubmit: (values) => savePublic(form, values),
		});
		form.addFieldUploadImage('profileImage', {
			label: t('user.profile.profileImage'),
			acceptedFiles: 'image/jpeg,image/png,image/gif',
			altTextLabel: undefined,
			value: profileImageUrl ? {url: profileImageUrl} : null,
		});
		person.addPublicFields(form);
		form.setValues(profile.value);
	}

	async function savePublic(form, {profileImage, ...values}) {
		const {profileImageUrl} = profile.value;
		// Not touched: undefined. Taken away: null.
		if (profileImage?.uploadId || (profileImage === null && profileImageUrl)) {
			const {data, fetch, isSuccess, validationError} = useFetch(
				useUrl('me/profile/image').apiUrl,
				{
					method: profileImage ? 'PUT' : 'DELETE',
					body: profileImage ? {uploadId: profileImage.uploadId} : undefined,
					expectValidationError: true,
				},
			);
			await fetch();
			if (validationError.value) {
				const {uploadId, ...others} = validationError.value.errors;
				return {
					validationError: {errors: {profileImage: uploadId, ...others}},
				};
			}
			if (!isSuccess.value) {
				return {};
			}
			// It is stored now, also if something is wrong with the rest.
			const url = data.value?.data?.profileImageUrl ?? null;
			profile.value.profileImageUrl = url;
			form.setValue('profileImage', url && {url});
		}

		return save(profileUrl.value, 'PATCH', values);
	}

	async function save(url, method, body) {
		const {data, fetch, validationError} = useFetch(url, {
			method,
			body,
			expectValidationError: true,
		});
		await fetch();
		return {data: data.value?.data, validationError: validationError.value};
	}

	function buildPassword(form) {
		startForm(form, 'password', {
			customSubmit: async ({currentPassword, password, repeated}) => {
				const answer =
					password === repeated
						? await savePassword({currentPassword, password})
						: {
								validationError: {
									errors: {
										repeated: [t('user.register.form.passwordsDoNotMatch')],
									},
								},
							};
				if (answer.validationError) {
					// Nobody can see what is wrong in them.
					form.setValues({currentPassword: '', password: '', repeated: ''});
				}
				return answer;
			},
		});
		form.addGroup(
			'default',
			{
				label: t('user.changePassword'),
				description: t('user.profile.changePasswordInstructions'),
			},
			{override: true},
		);
		const options = {inputType: 'password', isRequired: true, value: ''};
		form.addFieldText('currentPassword', {
			label: t('user.profile.oldPassword'),
			autocomplete: 'current-password',
			...options,
		});
		form.addFieldText('password', {
			label: t('user.profile.newPassword'),
			description: t('user.register.form.passwordLengthRestriction', {
				length: session.user.site.minPasswordLength,
			}),
			autocomplete: 'new-password',
			...options,
		});
		form.addFieldText('repeated', {
			label: t('user.profile.repeatNewPassword'),
			autocomplete: 'new-password',
			...options,
		});
	}

	async function savePassword(body) {
		const {fetch, isSuccess, validationError} = useFetch(
			useUrl('me/password').apiUrl,
			{method: 'PUT', body, expectValidationError: true},
		);
		await fetch();
		return {
			data: isSuccess.value ? {} : null,
			validationError: validationError.value,
		};
	}

	/** Roles that are open to everybody, here and in the other journals of the site */
	async function buildRoles(form) {
		const {data: here, fetch: fetchHere} = useFetch(useUrl('me/roles').apiUrl);
		const {data: elsewhere, fetch: fetchElsewhere} = useFetch(
			useUrl('me/roles/elsewhere').apiUrl,
		);
		await Promise.all([fetchHere(), fetchElsewhere()]);

		const journals = [
			{...session.context, roles: here.value?.data ?? []},
			...(elsewhere.value?.data ?? []),
		];
		startForm(form, 'roles', {
			customSubmit: (values) => saveRoles(journals, values),
		});

		journals.forEach(({id, name, roles}, index) => {
			if (index === 1) {
				form.addGroup('elsewhere', {
					label: t('user.profile.form.showOtherContexts'),
					unfoldedLabel: t('user.profile.form.hideOtherContexts'),
					isFolded: true,
				});
			}
			if (roles.length) {
				form.addFieldOptions(`journal${id}`, 'checkbox', {
					groupId: index ? 'elsewhere' : 'default',
					label: t('user.register.registerAs', {contextName: name}),
					options: roles.map(({userGroupId, name}) => ({
						value: userGroupId,
						label: escapeHtml(localize(name)),
					})),
					value: roles
						.filter(({hasRole}) => hasRole)
						.map(({userGroupId}) => userGroupId),
				});
			}
		});
		if (hasReviews()) {
			person.addInterestsField(form);
			form.setValues({interests: toTerms(profile.value.interests)});
		}
	}

	async function saveRoles(journals, {interests, ...chosen}) {
		const changes = journals.map(({id, path, roles}) => ({
			path,
			...findRoleChanges(roles, chosen[`journal${id}`] ?? []),
		}));
		const missed = changes
			.flatMap(({leave}) => leave)
			.filter(({isInUse}) => isInUse);
		if (missed.length && !(await confirmLeaving(missed))) {
			return {};
		}

		for (const {path, join, leave} of changes) {
			// The same address in another journal
			const url = new URL(`../${path}/me/roles`, useUrl('').apiUrl.value).href;
			for (const role of join) {
				const {validationError, data} = await save(url, 'POST', {
					userGroupId: role.userGroupId,
				});
				if (!data) {
					return {validationError};
				}
				role.hasRole = true;
			}
			for (const role of leave) {
				const {fetch, isSuccess} = useFetch(`${url}/${role.userGroupId}`, {
					method: 'DELETE',
				});
				await fetch();
				if (!isSuccess.value) {
					return {};
				}
				role.hasRole = false;
			}
		}

		return save(
			profileUrl.value,
			'PATCH',
			interests ? {interests: toNames(interests)} : {},
		);
	}

	/** Somebody who still has work in these roles could not open it any more. */
	function confirmLeaving(roles) {
		return new Promise((resolve) =>
			openDialog({
				title: t('user.roles'),
				message: t('account.leaveRoleInUse', {
					roles: escapeHtml(
						roles
							.map(({name}) => localize(name))
							.join(t('common.commaListSeparator')),
					),
				}),
				modalStyle: 'negative',
				close: () => resolve(false),
				actions: [
					{
						label: t('common.save'),
						isWarnable: true,
						callback: (close) => {
							resolve(true);
							close();
						},
					},
					{label: t('common.cancel'), callback: (close) => close()},
				],
			}),
		);
	}

	async function buildNotifications(form) {
		const {apiUrl} = useUrl('me/notificationPreferences');
		const {data, fetch} = useFetch(apiUrl);
		await fetch();
		const preferences = data.value?.data ?? [];

		startForm(form, 'notifications', {
			customSubmit: async (values) => {
				const {data, validationError} = await save(
					apiUrl.value,
					'PATCH',
					values,
				);
				return {data: data ? {} : null, validationError};
			},
		});
		form.form.value.groups = [];
		const labels = {
			readers: t('notification.type.public'),
			submissions: t('notification.type.submissions'),
			reviewing: t('notification.type.reviewing'),
			editors: t('user.role.editors'),
		};
		const deliveryLabels = {
			none: t('account.delivery.none'),
			app: t('account.delivery.app'),
			email: t('account.delivery.email'),
			appAndEmail: t('account.delivery.appAndEmail'),
		};

		[...new Set(preferences.map(({category}) => category))].forEach((id) =>
			form.addGroup(id, {label: labels[id]}),
		);
		preferences.forEach(({type, label, category, delivery, options}) =>
			form.addFieldSelect(type, {
				groupId: category,
				label,
				options: DELIVERIES.filter((name) => options.includes(name)).map(
					(name) => ({value: name, label: deliveryLabels[name]}),
				),
				value: delivery,
			}),
		);
	}

	return {
		buildIdentity,
		buildContact,
		buildEmail,
		buildPublic,
		buildPassword,
		buildRoles,
		buildNotifications,
	};
}
