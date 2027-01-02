import {useLocalize} from '@/composables/useLocalize';
import {nameOf} from '../onix/codeLists.js';
import {describeTerms} from '../sales/fileTermsForm.js';

/** What plugins can change with useExtender(): the columns and actions of the tables. */
export function usePublicationFormatManagerConfig() {
	const {t, localize} = useLocalize();

	const getAvailability = (isAvailable) =>
		isAvailable
			? t('grid.catalogEntry.isAvailable')
			: t('grid.catalogEntry.isNotAvailable');

	/** @param {Array} productForms - What ONIX calls the formats, see codeLists.js */
	function getColumns({productForms}) {
		return [
			{
				header: t('common.name'),
				component: 'PublicationFormatCellName',
			},
			{
				header: t('grid.catalogEntry.publicationFormatType'),
				props: {
					getText: ({entryKey}) => nameOf(productForms, entryKey),
				},
			},
			{
				header: t('grid.catalogEntry.availability'),
				props: {getText: ({isAvailable}) => getAvailability(isAvailable)},
			},
		];
	}

	function getItemActions({format: {can, isAvailable}}) {
		return [
			can.update && {label: t('common.edit'), icon: 'Edit', name: 'formatEdit'},
			can.update && {
				label: t('submission.metadata'),
				icon: 'FileText',
				name: 'formatProduct',
			},
			can.update && {
				label: isAvailable ? t('common.disable') : t('common.enable'),
				icon: 'View',
				name: 'formatSwitch',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'formatDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	function getFileColumns({format, chapters}) {
		const titleOf = (id) =>
			localize(chapters.find((chapter) => chapter.id === id)?.fullTitle);

		return [
			{
				header: t('common.name'),
				component: 'PublicationFormatFileCellName',
			},
			chapters.length > 0 && {
				header: t('submission.chapter'),
				props: {getText: ({chapterId}) => titleOf(chapterId)},
			},
			{
				header: t('grid.catalogEntry.availability'),
				props: {
					getText: ({id}) =>
						describeTerms(format.fileTerms.find(({fileId}) => fileId === id)),
				},
			},
		].filter(Boolean);
	}

	function getFileActions({format, file, chapters}) {
		return [
			file.can.update && {
				label: t('grid.action.editMetadata'),
				icon: 'Edit',
				name: 'fileEdit',
			},
			file.can.update &&
				chapters.length > 0 && {
					label: t('submission.chapter'),
					icon: 'FileText',
					name: 'fileChapter',
				},
			file.can.update &&
				file.supportsDependentFiles && {
					label: t('submission.manageDependentFiles'),
					icon: 'FileText',
					name: 'fileManageDependentFiles',
				},
			file.can.viewHistory && {
				label: t('grid.action.moreInformation'),
				icon: 'View',
				name: 'fileMoreInfo',
			},
			format.can.update && {
				label: t('editor.monograph.approvedProofs.edit'),
				icon: 'Payment',
				name: 'fileTerms',
			},
			file.can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'fileDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions, getFileColumns, getFileActions};
}
