import {watch} from 'vue';
import {localize, t} from '@/utils/i18n';

/** Files of reviewers have no genre and are never replaced, only added. */
const isDescribed = (fileStage) => fileStage !== 'reviewAttachment';

/** Files can have the same name: with the number that they have in the list, and what they are */
const describe = ({id, name, genre}) =>
	[`${id}: ${localize(name)}`, genre && `(${localize(genre.name)})`]
		.filter(Boolean)
		.join(' ');

/** Images and styles that belong to a file have genres of their own. */
export function getGenresOf(fileStage, genres) {
	return genres.filter(
		({isDependent}) => isDependent === (fileStage === 'dependent'),
	);
}

/**
 * The first step of adding a file: the file itself, what it is, and whether it
 * replaces another one. Gives `{file, genreId, revisedFileId}`.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {string} options.id
 * @param {string} options.fileStage
 * @param {Array} options.files - Those that are there already
 * @param {Array} options.genres
 */
export function buildFileUploadForm(form, {id, fileStage, files, genres}) {
	form.initEmptyForm(id, {
		action: 'emit',
		// With the name, which is not in what the API takes.
		toRequest: (values) => ({...values, file: form.getValue('file')}),
	});
	form.addPage('default', {submitButton: {label: t('common.continue')}});
	form.addGroup('default');

	const revisable = isDescribed(fileStage)
		? files.filter(({can}) => can.revise)
		: [];

	if (revisable.length) {
		form.addFieldSelect('revisedFileId', {
			label: t('submission.upload.selectOptionalFileToRevise'),
			options: [
				{value: '', label: t('submission.upload.uploadNewFile')},
				...revisable.map((file) => ({value: file.id, label: describe(file)})),
			],
			size: 'large',
			value: '',
		});
	}

	if (isDescribed(fileStage)) {
		const options = getGenresOf(fileStage, genres);
		form.addFieldSelect('genreId', {
			label: t('submission.upload.fileContents'),
			options: [
				{value: '', label: t('submission.upload.selectComponent')},
				...options.map(({id, name}) => ({value: id, label: localize(name)})),
			],
			size: 'large',
			isRequired: true,
			value: options.length === 1 ? options[0].id : '',
		});
	}

	form.addFieldUpload('file', {
		label: t('common.file'),
		isRequired: true,
	});

	// A new version is what the old one was.
	watch(
		() => form.getField('revisedFileId')?.value,
		(revisedFileId) => {
			const genre = form.getField('genreId');
			if (!genre) {
				return;
			}
			const revised = files.find(({id}) => id === Number(revisedFileId));
			genre.disabled = !!revised;
			genre.isRequired = !revised;
			if (revised) {
				form.setValue('genreId', revised.genreId ?? '');
			}
		},
	);
}
