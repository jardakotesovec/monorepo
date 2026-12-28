import {useLocalize} from '@/composables/useLocalize';
import {useRoleLevels} from './roleLevels.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useUserGroupManagerConfig() {
	const {t} = useLocalize();
	const {getStages} = useRoleLevels();

	function getColumns() {
		return [
			{
				id: 'name',
				header: t('settings.roles.roleName'),
				component: 'UserGroupManagerCellName',
			},
			{
				id: 'level',
				header: t('settings.roles.from'),
				component: 'UserGroupManagerCellLevel',
			},
			...getStages().map(({id, name}) => ({
				id,
				header: name,
				component: 'UserGroupManagerCellStage',
				props: {stage: id, stageName: name},
			})),
			{
				id: 'actions',
				header: t('common.moreActions'),
				component: 'UserGroupManagerCellActions',
				headerSrOnly: true,
			},
		];
	}

	function getItemActions({userGroup}) {
		return [
			userGroup.can.update && {
				label: t('common.edit'),
				name: 'editUserGroup',
				icon: 'Edit',
			},
			userGroup.can.delete &&
				!userGroup.isDefault &&
				!userGroup.isInUse && {
					label: t('common.remove'),
					name: 'deleteUserGroup',
					icon: 'Cancel',
					isWarnable: true,
				},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
