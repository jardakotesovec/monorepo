import {useLocalize} from '@/composables/useLocalize';
import {getLibraryFileTypes} from './libraryFileTypes.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useLibraryFileManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		const types = getLibraryFileTypes();

		return [
			{
				header: t('grid.libraryFiles.column.files'),
				component: 'LibraryFileManagerCellName',
			},
			{
				header: t('common.type'),
				props: {
					getText: ({type}) => types.find(({value}) => value === type)?.label,
				},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'fileEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'fileDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
