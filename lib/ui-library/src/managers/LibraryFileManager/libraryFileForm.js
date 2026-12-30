import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {getLibraryFileTypeOptions} from './libraryFileTypes.js';

/**
 * The form to add a file to a library, or to edit the given one
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {string} options.path - Of the library in the API
 * @param {boolean} options.canBePublic - Those of a submission never are
 * @param {Object} [options.file]
 */
export function buildLibraryFileForm(form, {path, canBePublic, file}) {
	const {t} = useLocalize();
	const {formatShortDateTime} = useDate();
	const {apiUrl} = useUrl(file ? `${path}/${file.id}` : path);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldTextArea,
		addFieldSelect,
		addFieldOptions,
		addFieldUpload,
		addFieldHtml,
	} = form;

	initEmptyForm('libraryFile', {
		action: apiUrl.value,
		method: file ? 'PATCH' : 'POST',
		toRequest,
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('name', {
		label: t('common.name'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldSelect('type', {
		label: t('common.type'),
		options: getLibraryFileTypeOptions(file),
		isRequired: true,
		value: null,
	});
	addFieldTextArea('description', {
		label: t('common.description'),
		isMultilingual: true,
		value: {},
	});
	addFieldUpload('file', {
		label: t('common.file'),
		isRequired: true,
		value: file ? {name: file.fileName, url: file.url} : null,
	});
	if (file) {
		addFieldHtml('createdAt', {
			label: t('common.dateUploaded'),
			description: formatShortDateTime(file.createdAt),
			isInert: true,
		});
	}
	if (canBePublic) {
		addFieldOptions('isPublic', 'checkbox', {
			label: t('common.publicAccess'),
			// A new file gets its number when it is saved.
			description: t('settings.libraryFiles.public.viewInstructions', {
				downloadUrl: `${useSessionStore().context.url}/libraryFiles/downloadPublic/${file?.id ?? 'id'}`,
			}),
			options: [{value: true, label: t('common.publicAccess')}],
			value: false,
		});
	}

	if (file) {
		setValues(file);
	}

	/** The present file is not sent again. */
	function toRequest({file: upload, ...values}) {
		return upload?.uploadId ? {...values, uploadId: upload.uploadId} : values;
	}
}
