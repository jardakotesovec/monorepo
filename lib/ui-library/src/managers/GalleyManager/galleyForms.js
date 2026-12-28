import {useFileFields} from '@/composables/useFileFields';
import {useSessionStore} from '@/stores/sessionStore';
import {t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {sendForm} from '@/utils/sendForm.js';

/**
 * The form to add a galley with its file, or to edit the given one. A file that
 * it has already is changed in a form of its own.
 */
export async function buildGalleyForm(form, {path, publication, galley}) {
	const {
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addFieldCheckbox,
	} = form;
	const {addGenreField, addUploadField} = useFileFields();

	initEmptyForm('galley', {
		customSubmit: submit,
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('label', {
		label: t('submission.layout.galleyLabel'),
		description: t('submission.layout.galleyLabelInstructions'),
		isRequired: true,
		value: galley?.label ?? '',
	});
	const {primaryLocale} = useSessionStore().journal;
	const languages = [...new Set([...publication.languages, galley?.locale])];
	addFieldSelect('locale', {
		label: t('common.language'),
		options: toFormLocales(languages.filter(Boolean)).map(({key, label}) => ({
			value: key,
			label,
		})),
		isRequired: true,
		value:
			galley?.locale ??
			(languages.includes(primaryLocale) ? primaryLocale : publication.locale),
	});
	if (publication.requirements.galleyPublisherId) {
		addFieldText('publisherId', {
			label: t('submission.publisherId'),
			description: t('submission.publisherId.description'),
			value: galley?.publisherId ?? '',
		});
	}
	addFieldCheckbox('isRemote', {
		label: t('submission.layout.galley.remotelyHostedContent'),
		value: !!galley?.remoteUrl,
	});
	addFieldText('remoteUrl', {
		label: t('submission.layout.galley.remoteURL'),
		showWhen: 'isRemote',
		isRequired: ['isRemote', [true]],
		size: 'large',
		value: galley?.remoteUrl ?? '',
	});
	addFieldText('urlPath', {
		label: t('publication.urlPath'),
		description: t('publication.urlPath.description'),
		showWhen: ['isRemote', false],
		value: galley?.urlPath ?? '',
	});
	if (!galley?.file) {
		const whenHere = {
			showWhen: ['isRemote', false],
			// One can have been left without a file on purpose.
			isRequired: galley ? false : ['isRemote', [false]],
		};
		await addGenreField(form, whenHere);
		addUploadField(form, whenHere);
	}

	/** First the galley, then its file. If that was refused, the next attempt does not add the galley again. */
	let added = null;
	async function submit({
		isRemote,
		remoteUrl,
		urlPath,
		genreId,
		file,
		...values
	}) {
		const present = galley ?? added;
		const saved = await sendForm(
			present ? `${path}/${present.id}` : path,
			present ? 'PATCH' : 'POST',
			{
				...values,
				// What belongs to the other kind goes.
				remoteUrl: isRemote ? remoteUrl : null,
				urlPath: isRemote ? null : urlPath,
			},
		);
		if (!saved.data || isRemote || !file?.uploadId) {
			return saved;
		}

		added = saved.data;
		return sendGalleyFile(publication, added, {
			genreId,
			uploadId: file.uploadId,
		});
	}
}

/** The form for the first file of a galley, or for a new version of the present one */
export async function buildGalleyFileForm(form, {publication, galley}) {
	const {addGenreField, addUploadField} = useFileFields();

	form.initEmptyForm('galleyFile', {
		method: 'POST',
		customSubmit: ({genreId, file: {uploadId}}) =>
			sendGalleyFile(publication, galley, {genreId, uploadId}),
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	await addGenreField(form, {file: galley.file});
	addUploadField(form);
}

/** The API answers with the file. What the form has saved is the galley with it. */
async function sendGalleyFile({submissionId}, galley, body) {
	const files = `submissions/${submissionId}/files`;

	const {data: file, validationError} = await (galley.file
		? sendForm(`${files}/${galley.file.id}/revisions`, 'POST', body)
		: sendForm(files, 'POST', {
				...body,
				fileStage: 'galley',
				galleyId: galley.id,
			}));
	return {data: file && {...galley, file}, validationError};
}
