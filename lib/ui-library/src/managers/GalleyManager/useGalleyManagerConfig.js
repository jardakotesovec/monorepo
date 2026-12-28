import {useLocalize} from '@/composables/useLocalize';
import {getLanguageName} from '@/utils/languages';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useGalleyManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{header: t('common.name'), component: 'GalleyManagerCellName'},
			{
				header: t('common.language'),
				props: {getText: ({locale}) => getLanguageName(locale)},
			},
		];
	}

	function getItemActions({galley, publication}) {
		const {remoteUrl, file} = galley;
		const canManage = publication.can.manageGalleys;

		return [
			canManage && {label: t('common.edit'), icon: 'Edit', name: 'galleyEdit'},
			canManage &&
				!remoteUrl && {
					label: t('submission.changeFile'),
					icon: 'New',
					name: 'galleyChangeFile',
				},
			!remoteUrl &&
				file?.can.update && {
					label: t('grid.action.editMetadata'),
					icon: 'Edit',
					name: 'galleyEditFileMetadata',
				},
			!remoteUrl &&
				file?.can.update &&
				file.supportsDependentFiles && {
					label: t('submission.manageDependentFiles'),
					icon: 'FileText',
					name: 'galleyManageDependentFiles',
				},
			!remoteUrl &&
				file?.can.viewHistory && {
					label: t('grid.action.moreInformation'),
					icon: 'View',
					name: 'galleyMoreInfo',
				},
			canManage && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'galleyDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
