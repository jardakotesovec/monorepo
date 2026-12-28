import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useCustomBlockManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('plugins.generic.customBlockManager.blockName'),
				props: {getText: ({title}) => localize(title)},
			},
		];
	}

	function getItemActions() {
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'customBlockEdit'},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'customBlockDelete',
				isWarnable: true,
			},
		];
	}

	return {getColumns, getItemActions};
}
