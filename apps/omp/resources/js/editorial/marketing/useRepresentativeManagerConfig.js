import {useLocalize} from '@/composables/useLocalize';
import {nameOf} from '../onix/codeLists.js';

/** What plugins can change with useExtender(): the columns and actions of the tables. */
export function useRepresentativeManagerConfig() {
	const {t} = useLocalize();

	/** @param {Object} args.codes - The lists of roles, or null while they are loaded */
	function getColumns({codes}) {
		return [
			{
				header: t('grid.catalogEntry.representativeName'),
				props: {getText: ({name}) => name},
			},
			{
				header: t('grid.catalogEntry.representativeRole'),
				props: {
					getText: ({isSupplier, role}) =>
						codes &&
						nameOf(isSupplier ? codes.supplierRoles : codes.agentRoles, role),
				},
			},
		];
	}

	function getItemActions() {
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'representativeEdit'},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'representativeDelete',
				isWarnable: true,
			},
		];
	}

	return {getColumns, getItemActions};
}
