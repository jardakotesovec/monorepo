import {localize, t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';

/**
 * The fields about a file of a submission. Each function takes the functions
 * of useForm(), and `options` for the fields.
 */
export function useFileFields() {
	/**
	 * What kind of file it is. Files that others show, such as the images of a
	 * page, have types of their own.
	 */
	async function addGenreField(
		{addFieldSelect},
		{isDependent = false, file, ...options} = {},
	) {
		const genres = ((await loadData('genres')) ?? []).filter(
			(genre) =>
				genre.id === file?.genreId ||
				(genre.isEnabled && genre.isDependent === isDependent),
		);
		addFieldSelect('genreId', {
			label: t('submission.submit.genre.label'),
			description: t('submission.submit.genre.description'),
			options: genres.map(({id, name}) => ({value: id, label: localize(name)})),
			isRequired: true,
			size: 'large',
			value: file?.genreId ?? (genres.length === 1 ? genres[0].id : null),
			...options,
		});
	}

	function addUploadField({addFieldUpload}, options = {}) {
		addFieldUpload('file', {
			label: t('common.file'),
			isRequired: true,
			value: null,
			...options,
		});
	}

	return {addGenreField, addUploadField};
}
