import {localize, t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {sendForm} from '@/utils/sendForm.js';
import {afterChange} from '@/pages/workflow/publication/formReactions.js';
import {loadCodeLists, toOptions} from '../onix/codeLists.js';

const Kinds = ['digital', 'remote', 'physical'];

const getKind = ({isPhysical, remoteUrl}) =>
	(isPhysical && 'physical') || (remoteUrl && 'remote') || 'digital';

/**
 * What ONIX calls a format, by the codes of its product forms: audio, hardback, paperback, and digital on a
 * carrier or delivered electronically. There are many more, but a press seldom has them.
 */
const ProductForms = ['AA', 'BB', 'BC', 'DA', 'EA'];

/** What a new format is, by its kind */
const getUsualProductForm = (kind) => (kind === 'physical' ? 'BC' : 'DA');

/** The form to add a format, or to edit the given one. Files are added afterwards. */
export async function buildPublicationFormatForm(
	form,
	{path, publication, format},
) {
	const {productForms} = await loadCodeLists(['productForms']);

	form.initEmptyForm('publicationFormat', {
		locales: toFormLocales(publication.languages),
		customSubmit: ({kind, remoteUrl, ...values}) => {
			const body = {
				...values,
				isPhysical: kind === 'physical',
				remoteUrl: kind === 'remote' ? remoteUrl : null,
				...(kind === 'remote' && {urlPath: null}),
			};
			return format
				? sendForm(`${path}/${format.id}`, 'PATCH', body)
				: sendForm(path, 'POST', body);
		},
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');

	form.addFieldText('name', {
		label: t('common.name'),
		isMultilingual: true,
		isRequired: true,
		value: {...format?.name},
	});
	const labels = {
		digital: t('monograph.publicationFormat.digitalInformation'),
		remote: t('grid.catalogEntry.remotelyHostedContent'),
		physical: t('grid.catalogEntry.physicalFormat'),
	};
	form.addFieldOptions('kind', 'radio', {
		label: t('grid.catalogEntry.publicationFormatDetails'),
		options: Kinds.map((value) => ({value, label: labels[value]})),
		isRequired: true,
		value: getKind(format ?? {}),
	});
	form.addFieldSelect('entryKey', {
		label: t('grid.catalogEntry.publicationFormatType'),
		options: toOptions(
			productForms.filter(({code}) =>
				[...ProductForms, format?.entryKey].includes(code),
			),
		),
		size: 'large',
		isRequired: true,
		value: format?.entryKey ?? getUsualProductForm('digital'),
	});
	form.addFieldText('remoteUrl', {
		label: t('grid.catalogEntry.remoteURL'),
		showWhen: ['kind', 'remote'],
		isRequired: ['kind', ['remote']],
		size: 'large',
		value: format?.remoteUrl ?? '',
	});
	form.addFieldText('urlPath', {
		label: t('publication.urlPath'),
		description: t('publication.urlPath.description'),
		// The files elsewhere have the address of that place.
		showWhen: ['kind', ['digital', 'physical']],
		value: format?.urlPath ?? '',
	});
	form.addFieldText('isbn13', {
		label: `${t('grid.catalogEntry.isbn')}-13`,
		description: t('grid.catalogEntry.isbn13.description'),
		value: format?.isbn13 ?? '',
	});
	form.addFieldText('isbn10', {
		label: `${t('grid.catalogEntry.isbn')}-10`,
		description: t('grid.catalogEntry.isbn10.description'),
		value: format?.isbn10 ?? '',
	});
	if (publication.requirements.formatPublisherId) {
		form.addFieldText('publisherId', {
			label: t('submission.publisherId'),
			description: t('submission.publisherId.description'),
			value: format?.publisherId ?? '',
		});
	}

	let shown = form.getValue('kind');
	afterChange(form, () => {
		const kind = form.getValue('kind');
		// What somebody chose stays as it is.
		if (form.getValue('entryKey') === getUsualProductForm(shown)) {
			form.setValue('entryKey', getUsualProductForm(kind));
		}
		shown = kind;
	});
}

/** Which chapter a file has. Without one it is of the whole book. */
export function buildFileChapterForm(form, {submission, file, chapters}) {
	form.initEmptyForm('publicationFormatFileChapter', {
		// Answers with the file, and the list has formats.
		customSubmit: async ({chapterId}) => {
			const {data, validationError} = await sendForm(
				`submissions/${submission.id}/files/${file.id}`,
				'PATCH',
				{chapterId: chapterId || null},
			);
			return {data: data && {}, validationError};
		},
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	form.addFieldSelect('chapterId', {
		label: t('submission.chapter'),
		options: chapters.map(({id, fullTitle}) => ({
			value: id,
			label: localize(fullTitle),
		})),
		size: 'large',
		value: file.chapterId,
	});
}
