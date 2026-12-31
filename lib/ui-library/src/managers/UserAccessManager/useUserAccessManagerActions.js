import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useMessageFields} from '@/composables/useMessageFields';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import UserMergeModal from './UserMergeModal.vue';
import {getPresentRoles} from './userRoles.js';
import {useUserAccountForm} from './useUserAccountForm.js';

/** What can be done with a user. Afterwards the list is loaded again with `reload`. */
export function useUserAccessManagerActions(reload) {
	const {t, localize} = useLocalize();
	const {openSideModal, closeSideModal} = useModal();
	const {notify} = useNotify();
	const {openForm} = useFormModal();
	const {confirmRequest} = useConfirmedRequest();
	const {addMessageFields} = useMessageFields();
	const {buildAccountForm} = useUserAccountForm();

	function openFormFor(
		path,
		method,
		{build, submitLabel, toRequest, ...props},
	) {
		openForm({
			...props,
			build: async (form) => {
				form.initEmptyForm(props.id, {
					action: useUrl(path).apiUrl.value,
					method,
					toRequest,
				});
				form.addPage('default', {
					submitButton: {label: submitLabel ?? t('common.save')},
				});
				form.addGroup('default');
				await build(form);
			},
		});
	}

	function addUser() {
		openForm({
			id: 'userAccount',
			title: t('grid.user.add'),
			message: t('manager.people.userCreatedSuccessfully'),
			build: (form) => buildAccountForm(form, null),
			onSaved: reload,
		});
	}

	function editAccount({user}) {
		openForm({
			id: 'userAccount',
			title: t('grid.user.edit'),
			description: `${user.name} (${user.username})`,
			message: t('common.changesSaved'),
			context: {user},
			build: (form) => buildAccountForm(form, user),
			onSaved: reload,
		});
	}

	function sendEmail({user}) {
		openFormFor(`users/${user.id}/message`, 'POST', {
			id: 'userEmail',
			title: t('grid.user.email'),
			description: `${user.name} <${user.email}>`,
			submitLabel: t('common.sendEmail'),
			message: t('userAccess.emailSent', {name: user.name}),
			build: (form) => addMessageFields(form),
			toRequest: (message) => ({message}),
		});
	}

	function editNotes({user}) {
		openFormFor(`users/${user.id}/editorialNotes`, 'PUT', {
			id: 'userNotes',
			title: t('user.gossip'),
			description: user.name,
			message: t('common.changesSaved'),
			build: ({addFieldRichTextArea}) =>
				addFieldRichTextArea('editorialNotes', {
					label: t('user.gossip'),
					description: t('user.gossip.description'),
					value: user.editorialNotes ?? '',
				}),
			onSaved: reload,
		});
	}

	function getRoleNames(user) {
		return getPresentRoles(user)
			.map(({name}) => localize(name))
			.join(t('common.commaListSeparator'));
	}

	function getRolesDescription(user) {
		return t('user.disabledModal.description', {roles: getRoleNames(user)});
	}

	function disableUser({user}) {
		openFormFor(`users/${user.id}/disable`, 'POST', {
			id: 'userDisable',
			title: t('user.disabledModal.title', {fullName: user.name}),
			description: getRolesDescription(user),
			submitLabel: t('grid.user.disable'),
			message: t('userAccess.disabled', {name: user.name}),
			build: ({addFieldTextArea}) =>
				addFieldTextArea('reason', {
					label: t('grid.user.disableReason'),
					description: t('grid.user.disableReasonDescription'),
					value: '',
				}),
			onSaved: reload,
		});
	}

	function enableUser({user}) {
		confirmRequest({
			title: t('user.enabledModal.title', {fullName: user.name}),
			message: `<p>${escapeHtml(getRolesDescription(user))}</p><p>${t('grid.user.enableReasonDescription')}</p>`,
			path: `users/${user.id}/enable`,
			method: 'POST',
			confirmLabel: t('grid.user.enable'),
			modalStyle: 'primary',
			onDone: reload,
		});
	}

	function removeUser({user}) {
		confirmRequest({
			title: t('grid.user.remove'),
			message: t('manager.people.confirmRemove'),
			path: `users/${user.id}/roles`,
			confirmLabel: t('grid.user.remove'),
			onDone: reload,
		});
	}

	function loginAs({user}) {
		confirmRequest({
			title: t('grid.action.logInAs'),
			message: t('grid.user.confirmLogInAs'),
			path: `users/${user.id}/impersonate`,
			method: 'POST',
			confirmLabel: t('common.ok'),
			modalStyle: 'primary',
			// Everything on the page belongs to this account, so all of it is loaded again.
			onDone: ({url}) => window.location.assign(url),
		});
	}

	function mergeUser({user}) {
		openSideModal(UserMergeModal, {
			user,
			onChosen: (into) =>
				confirmRequest({
					title: t('grid.action.mergeUser'),
					message: t('grid.user.mergeUsers.confirm', {
						oldUsername: escapeHtml(user.username),
						newUsername: escapeHtml(into.username),
					}),
					path: `users/${user.id}/merge`,
					method: 'POST',
					body: {intoUserId: into.id},
					confirmLabel: t('grid.user.mergeUsers.mergeUser'),
					onDone: () => {
						closeSideModal(UserMergeModal);
						notify(
							t('userAccess.merged', {
								oldUsername: user.username,
								newUsername: into.username,
							}),
							'success',
						);
						return reload();
					},
				}),
		});
	}

	return {
		addUser,
		editAccount,
		sendEmail,
		editNotes,
		disableUser,
		enableUser,
		removeUser,
		loginAs,
		mergeUser,
	};
}
