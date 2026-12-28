import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {getPresentRoles} from './userRoles.js';

/** What plugins can change with useExtender(): the columns, actions and the items above the table. */
export function useUserAccessManagerConfig() {
	const {t} = useLocalize();
	const session = useSessionStore();

	function getColumns() {
		return [
			{
				header: t('userAccess.tableHeader.name'),
				component: 'UserAccessManagerCellName',
			},
			{
				header: t('about.contact.email'),
				component: 'UserAccessManagerCellEmail',
			},
			{
				header: t('user.roles'),
				component: 'UserAccessManagerCellUserGroups',
			},
			{
				header: t('userAccess.tableHeader.startDate'),
				component: 'UserAccessManagerCellStartDate',
			},
			{
				header: t('user.dateLastLogin'),
				component: 'UserAccessManagerCellLastLogin',
			},
			{
				header: t('user.affiliation'),
				component: 'UserAccessManagerCellAffiliation',
			},
			{
				header: t('common.moreActions'),
				component: 'UserAccessManagerCellActions',
				headerSrOnly: true,
			},
		];
	}

	function getFilters() {
		return [
			{
				name: 'roleStatus',
				label: t('userAccess.show'),
				allLabel: t('userAccess.show.everybody'),
				options: [{value: 'current', label: t('userAccess.show.withRole')}],
			},
		];
	}

	function getItemActions({user}) {
		const {can} = user;
		const isOwn = user.id === session.user.id;

		return [
			can.manageRoles && {
				label: t('common.edit'),
				name: 'editUser',
				icon: 'Edit',
			},
			can.update && {
				label: t('manager.people.editProfile'),
				name: 'editAccount',
				icon: 'User',
			},
			{
				label: t('email.email'),
				name: 'sendEmail',
				icon: 'Email',
			},
			'editorialNotes' in user && {
				label: t('user.gossip'),
				name: 'editNotes',
				icon: 'Comment',
			},
			can.impersonate && {
				label: t('grid.user.logInAs'),
				name: 'loginAs',
				icon: 'LoginAs',
			},
			!isOwn &&
				can.manageRoles &&
				getPresentRoles(user).length && {
					label: t('grid.user.remove'),
					name: 'removeUser',
					icon: 'Cancel',
					isWarnable: true,
				},
			can.changeStatus && {
				label: user.isDisabled ? t('grid.user.enable') : t('grid.user.disable'),
				name: user.isDisabled ? 'enableUser' : 'disableUser',
				icon: user.isDisabled ? 'User' : 'DisableUser',
				isWarnable: !user.isDisabled,
			},
			can.merge && {
				label: t('grid.action.mergeUser'),
				name: 'mergeUser',
				icon: 'MergeUser',
			},
		].filter(Boolean);
	}

	/** @param {Object} args.can - What may be done with the list */
	function getTopItems({can}) {
		return [
			{component: 'UserAccessManagerActionSearch', props: {}},
			can.create && {
				component: 'UserAccessManagerActionAdd',
				props: {},
			},
		].filter(Boolean);
	}

	return {getColumns, getFilters, getItemActions, getTopItems};
}
