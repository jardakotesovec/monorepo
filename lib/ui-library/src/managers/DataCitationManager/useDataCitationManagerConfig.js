import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useDataCitationManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('submission.dataCitations.title'),
				component: 'DataCitationManagerCellCitation',
			},
		];
	}

	function getItemActions({publication}) {
		const canUpdate = publication.can.update;
		return [
			{label: t('common.view'), icon: 'View', name: 'dataCitationView'},
			canUpdate && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'dataCitationEdit',
			},
			canUpdate && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'dataCitationDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
