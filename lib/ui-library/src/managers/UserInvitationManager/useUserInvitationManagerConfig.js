import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useUserInvitationManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('invitation.tableHeader.name'),
				component: 'UserInvitationManagerCellName',
			},
			{
				header: t('about.contact.email'),
				component: 'UserInvitationManagerCellEmail',
			},
			{
				header: t('user.roles'),
				component: 'UserInvitationManagerCellRoles',
			},
			{
				header: t('common.status'),
				component: 'UserInvitationManagerCellStatus',
			},
			{
				header: t('user.affiliation'),
				component: 'UserInvitationManagerCellAffiliation',
			},
			{
				header: t('common.moreActions'),
				component: 'UserInvitationManagerCellActions',
				headerSrOnly: true,
			},
		];
	}

	function getItemActions({invitation}) {
		return invitation.can.cancel
			? [
					{label: t('common.edit'), name: 'editInvitation', icon: 'Edit'},
					{
						label: t('invitation.cancelInvite.actionName'),
						name: 'cancelInvitation',
						icon: 'Cancel',
						isWarnable: true,
					},
				]
			: [];
	}

	return {getColumns, getItemActions};
}
