import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useFunderManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('submission.funders.column.name'),
				component: 'FunderManagerCellFunder',
			},
		];
	}

	function getItemActions({submission}) {
		if (!submission.can.updateFunders) {
			return [];
		}
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'funderEdit'},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'funderDelete',
				isWarnable: true,
			},
		];
	}

	return {getColumns, getItemActions};
}
