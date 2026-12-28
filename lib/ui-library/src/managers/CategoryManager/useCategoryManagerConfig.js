import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useCategoryManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('grid.category.categoryName'),
				component: 'CategoryManagerCellName',
			},
			{
				header: t('manager.category.assignedTo'),
				component: 'CategoryManagerCellAssignedTo',
			},
			{
				header: t('common.moreActions'),
				component: 'CategoryManagerCellMoreActions',
				headerSrOnly: true,
			},
		];
	}

	function getItemActions({category}) {
		return [
			category.can.update && {
				label: t('common.add'),
				icon: 'Add',
				name: 'categoryAdd',
			},
			category.can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'categoryEdit',
			},
			category.can.delete && {
				label: t('manager.category.deleteCategory'),
				icon: 'Cancel',
				name: 'categoryDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
