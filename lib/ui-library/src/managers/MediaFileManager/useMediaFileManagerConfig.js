import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useMediaFileManagerConfig() {
	const {t} = useLocalize();

	/** The numbers of the files of a group come before these columns. */
	function getColumns() {
		return [
			{header: t('common.fileName'), component: 'MediaFileManagerCellName'},
			{header: t('common.type'), component: 'MediaFileManagerCellType'},
			{header: t('common.size'), component: 'MediaFileManagerCellSize'},
			{
				header: t('common.dateUploaded'),
				component: 'MediaFileManagerCellDateUploaded',
			},
		];
	}

	function getItemActions({mediaFile: {can, genre}}) {
		return [
			can.viewHistory && {
				label: t('grid.action.moreInformation'),
				name: 'mediaFileInfo',
				icon: 'View',
			},
			can.update && {
				label: t('grid.action.editMetadata'),
				name: 'mediaFileEditMetadata',
				icon: 'Edit',
			},
			can.update &&
				genre?.supportsFileVariants && {
					label: t('publication.mediaFiles.manuallyLinkMedia'),
					name: 'mediaFileManuallyLinkImage',
					icon: 'Upload',
				},
			can.delete && {
				label: t('grid.action.deleteFile'),
				name: 'mediaFileDelete',
				icon: 'Cancel',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
