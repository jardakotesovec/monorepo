import {useLocalize} from '@/composables/useLocalize';
import {getIdentifier} from './contributorRoleTypes.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useContributorRoleManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('manager.contributorRoles.name'),
				props: {getText: (role) => localize(role.name)},
			},
			{
				header: t('manager.contributorRoles.identifier'),
				props: {getText: (role) => getIdentifier(role.type)},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'roleEdit',
			},
			can.delete && {
				label: t('manager.contributorRoles.delete.role'),
				icon: 'Cancel',
				name: 'roleDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
