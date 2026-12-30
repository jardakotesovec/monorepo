import {app} from '@/app/app.js';
import {t} from '@/utils/i18n';

/** What files of the library can be for in any application, in the order of the list */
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

/** Those to choose from: what the application offers, and what the file already is, perhaps since an import */
export function getLibraryFileTypeOptions(file) {
	return getLibraryFileTypes().filter(
		({value}) => app.libraryFileTypes.includes(value) || file?.type === value,
	);
}
