import {IMPORT_EXTENSIONS} from '@/components/BodyTextEditor/documentImportFormats.js';
import {useLocalize} from '@/composables/useLocalize';

/**
 * What plugins can change with useExtender(): the columns, buttons and actions
 * of a list of files. All functions get
 *
 * - `managerConfig`: the entry of fileLists.js, with `canUpload`, `canSelect`,
 *   `canPick` and `canSendToEditor`
 * - `file`, for the actions of a file, or `filesCount`
 */
export function useFileManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns({managerConfig}) {
		return [
			managerConfig.canPick && {
				header: t('editor.submission.selectFiles'),
				headerSrOnly: true,
				component: 'FileManagerCellSelect',
				props: {},
			},
			{
				header: t('common.numero'),
				component: 'FileManagerCellNumero',
				props: {},
			},
			{
				header: t('common.fileName'),
				component: 'FileManagerCellFileName',
				props: {},
			},
			{
				header: t('common.dateUploaded'),
				component: 'FileManagerCellDateUploaded',
				props: {},
			},
			{
				header: t('common.type'),
				component: 'FileManagerCellType',
				props: {},
			},
			{
				header: t('common.moreActions'),
				headerSrOnly: true,
				component: 'FileManagerCellMoreActions',
				props: {},
			},
		].filter(Boolean);
	}

	function getTopItems({managerConfig}) {
		return [
			managerConfig.canUpload && {
				component: 'FileManagerActionButton',
				props: {label: t('common.upload'), action: 'fileUpload'},
			},
			managerConfig.canSelect && {
				component: 'FileManagerActionButton',
				props: {
					label: t('editor.submission.uploadSelectFiles'),
					action: 'fileSelectUpload',
				},
			},
		].filter(Boolean);
	}

	function getBottomItems({managerConfig, filesCount}) {
		return [
			managerConfig.hasDownloadAll &&
				!managerConfig.canPick &&
				filesCount && {
					component: 'FileManagerActionButton',
					props: {
						label: t('submission.files.downloadAll'),
						action: 'fileDownloadAll',
						isLink: true,
					},
				},
		].filter(Boolean);
	}

	function getItemActions({file, managerConfig}) {
		const canChange = !managerConfig.isReadOnly && !managerConfig.canPick;

		return [
			canChange &&
				managerConfig.canSendToEditor &&
				IMPORT_EXTENSIONS.includes(
					localize(file.name).split('.').pop().toLowerCase(),
				) && {
					label: t('grid.action.sendToTextEditor'),
					name: 'fileSendToEditor',
					icon: 'Edit',
				},
			canChange &&
				file.can.update && {
					label: t('grid.action.updateFile'),
					name: 'fileEdit',
					icon: 'UpdateFile',
				},
			file.can.viewHistory && {
				label: t('grid.action.moreInformation'),
				name: 'fileSeeNotes',
				icon: 'View',
			},
			canChange &&
				file.can.delete && {
					label: t('grid.action.delete'),
					name: 'fileDelete',
					isWarnable: true,
					icon: 'Cancel',
				},
		].filter(Boolean);
	}

	return {getColumns, getTopItems, getBottomItems, getItemActions};
}
