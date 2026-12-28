import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the tables. */
export function useNavigationMenuManagerConfig() {
	const {t} = useLocalize();

	/** @param {Function} getItemName - (itemId) => 'About' */
	function getMenuColumns(getItemName) {
		return [
			{
				header: t('common.title'),
				props: {getText: ({title}) => title},
			},
			{
				header: t('manager.navigationMenuItems'),
				props: {
					getText: ({items}) =>
						items
							.flatMap(({itemId, children}) => [
								itemId,
								...children.map((child) => child.itemId),
							])
							.map(getItemName)
							.join(t('common.commaListSeparator')),
				},
			},
		];
	}

	function getMenuActions({can}) {
		return [
			can.update && {label: t('common.edit'), icon: 'Edit', name: 'menuEdit'},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'menuDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	function getMenuItemColumns() {
		return [{header: t('common.title'), props: {getText: ({name}) => name}}];
	}

	function getMenuItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'menuItemEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'menuItemDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {
		getMenuColumns,
		getMenuActions,
		getMenuItemColumns,
		getMenuItemActions,
	};
}
