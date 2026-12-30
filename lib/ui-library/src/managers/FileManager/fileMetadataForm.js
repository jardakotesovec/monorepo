import {t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {isRevision} from './fileLists.js';

const isDate = (text) => /^\d{4}-\d{2}-\d{2}$/.test(text);

/**
 * The form with the name of a file and what else is asked about it, which
 * depends on its genre.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {string} options.id
 * @param {string} options.action
 * @param {string} options.method
 * @param {string} options.locale - Of the submission
 * @param {Array} options.languages - From `meta.languages` of the list of files
 * @param {string} options.fileStage
 * @param {string} [options.category] - Of the genre
 * @param {Object} [options.file] - The present values
 * @param {string} options.submitLabel
 * @param {string} [options.cancelLabel]
 * @param {Function} [options.toRequest]
 */
export function buildFileMetadataForm(
	form,
	{
		id,
		action,
		method,
		locale,
		languages,
		fileStage,
		category,
		file = {},
		submitLabel,
		cancelLabel,
		toRequest,
	},
) {
	const {addGroup, addFieldText, addFieldTextArea} = form;

	form.initEmptyForm(id, {
		action,
		method,
		locales: toFormLocales(languages),
		toRequest,
	});
	Object.assign(form.form.value, {
		primaryLocale: locale,
		visibleLocales: [locale],
	});
	form.addPage('default', {
		submitButton: {label: submitLabel},
		...(cancelLabel && {cancelButton: {label: cancelLabel}}),
	});

	addGroup('default');
	addFieldText('name', {
		...(fileStage === 'media'
			? {
					label: t('publication.mediaFiles.metadataName'),
					description: t('publication.mediaFiles.metadataNameDescription'),
				}
			: {label: t('submission.form.name')}),
		isMultilingual: true,
		isRequired: true,
		size: 'large',
		value: {...file.name},
	});
	if (isRevision(fileStage)) {
		form.addFieldRichTextArea('summaryOfChanges', {
			label: t('submission.form.summaryOfChanges'),
			description: t('submission.form.summaryOfChanges.description'),
			value: file.summaryOfChanges ?? '',
		});
	}

	if (category === 'supplementary') {
		addGroup('supplementary');
		addFieldTextArea('description', {
			groupId: 'supplementary',
			label: t('common.description'),
			isMultilingual: true,
			value: {...file.description},
		});
		[
			['creator', t('submission.supplementary.creator')],
			['publisher', t('submission.supplementary.publisher')],
			['source', t('common.source')],
			['subject', t('submission.supplementary.subject')],
			['sponsor', t('submission.supplementary.sponsor')],
		].forEach(([name, label]) =>
			addFieldText(name, {
				groupId: 'supplementary',
				label,
				isMultilingual: true,
				size: 'large',
				value: {...file[name]},
			}),
		);
		const date = {
			groupId: 'supplementary',
			label: t('common.date'),
			value: file.creationDate ?? '',
		};
		// Older entries are free text, which a field for dates would lose.
		if (!file.creationDate || isDate(file.creationDate)) {
			form.addFieldDate('creationDate', date);
		} else {
			addFieldText('creationDate', date);
		}
		addFieldText('language', {
			groupId: 'supplementary',
			label: t('common.language'),
			value: file.language ?? '',
		});
	}

	if (category === 'artwork') {
		addGroup('artwork');
		[
			['caption', t('grid.artworkFile.caption')],
			['credit', t('grid.artworkFile.credit')],
			['copyrightOwner', t('grid.artworkFile.copyrightOwner')],
			['terms', t('grid.artworkFile.permissionTerms')],
		].forEach(([name, label]) =>
			addFieldTextArea(name, {
				groupId: 'artwork',
				label,
				size: 'small',
				value: file[name] ?? '',
			}),
		);
	}
}
