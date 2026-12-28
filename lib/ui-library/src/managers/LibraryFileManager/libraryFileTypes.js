import {t} from '@/utils/i18n';

/** What the files of the library are for, in the order of the list */
export function getLibraryFileTypes() {
	return [
		{value: 'contract', label: t('settings.libraryFiles.category.contracts')},
		{value: 'marketing', label: t('settings.libraryFiles.category.marketing')},
		{
			value: 'permission',
			label: t('settings.libraryFiles.category.permissions'),
		},
		{value: 'report', label: t('settings.libraryFiles.category.reports')},
		{value: 'other', label: t('settings.libraryFiles.category.other')},
	];
}

/** Those to choose from. Contracts are for books, so there are only the ones that came with an import. */
export function getLibraryFileTypeOptions(file) {
	return getLibraryFileTypes().filter(
		({value}) => value !== 'contract' || file?.type === value,
	);
}
