import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {getLicenseName} from '@/utils/licenses';
import {loadData} from '@/utils/loadData.js';
import {sendForm} from '@/utils/sendForm.js';

/** The form to add a chapter, or to edit the given one. Its authors are some of the contributors of the version. */
export async function buildChapterForm(
	form,
	{version, path, submission, publication, chapter},
) {
	const [contributors, formats] = await Promise.all([
		loadData(`${version}/contributors`),
		publication.can.manageGalleys && loadData(`${version}/publicationFormats`),
	]);
	// A file has one chapter. What another one has is not offered.
	const files = (formats || [])
		.flatMap(({files}) => files)
		.filter(({chapterId}) => !chapterId || chapterId === chapter?.id);

	form.initEmptyForm('chapter', {
		locales: toFormLocales(publication.languages),
		customSubmit: (values) =>
			chapter
				? sendForm(`${path}/${chapter.id}`, 'PATCH', values)
				: sendForm(path, 'POST', values),
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');

	form.addFieldText('title', {
		label: t('common.title'),
		isMultilingual: true,
		isRequired: true,
		size: 'large',
		value: {...chapter?.title},
	});
	form.addFieldText('subtitle', {
		label: t('common.subtitle'),
		isMultilingual: true,
		size: 'large',
		value: {...chapter?.subtitle},
	});
	if (contributors?.length) {
		form.addFieldOptions('contributorIds', 'checkbox', {
			label: t('submission.authors'),
			// Readers see them in this order.
			isOrderable: true,
			options: contributors.map(({id, name}) => ({
				value: id,
				label: escapeHtml(name),
			})),
			value: chapter?.authors.map(({id}) => id) ?? [],
		});
	}
	form.addFieldRichTextArea('abstract', {
		label: t('common.abstract'),
		isMultilingual: true,
		value: {...chapter?.abstract},
	});
	form.addFieldText('pages', {
		label: t('submission.chapter.pages'),
		value: chapter?.pages ?? '',
	});
	if (files.length) {
		form.addFieldOptions('fileIds', 'checkbox', {
			label: t('submission.files'),
			options: files.map(({id, name}) => ({
				value: id,
				label: escapeHtml(localize(name)),
			})),
			value: files.filter(({chapterId}) => chapterId).map(({id}) => id),
		});
	}
	form.addFieldOptions('hasPage', 'checkbox', {
		label: t('publication.chapter.landingPage'),
		// One with a DOI has to have an address.
		description: chapter?.doi
			? t('publication.chapter.landingPage.doi.description')
			: undefined,
		options: [
			{
				value: true,
				label: t('publication.chapter.hasLandingPage'),
				disabled: !!chapter?.doi,
			},
		],
		value: !!(chapter?.hasPage || chapter?.doi),
	});
	if (submission.hasChapterDates) {
		form.addFieldDate('publicationDate', {
			label: t('publication.datePublished'),
			value: chapter?.publicationDate ?? '',
		});
	}
	if (submission.workType === 'editedVolume') {
		addLicenseField(form, publication, chapter);
	}
	if (publication.requirements.chapterPublisherId) {
		form.addFieldText('publisherId', {
			label: t('submission.publisherId'),
			value: chapter?.publisherId ?? '',
		});
	}
}

/** Without one it is that of the version for its chapters, of the version, or of the press, from the day of publishing. */
function addLicenseField(form, publication, chapter) {
	const usual =
		publication.chapterLicenseUrl ||
		publication.licenseUrl ||
		publication.defaultRights.licenseUrl;

	form.addFieldText('licenseUrl', {
		label: t('publication.chapter.licenseUrl'),
		description: usual
			? t('submission.license.description', {
					licenseUrl: escapeHtml(usual),
					licenseName: escapeHtml(getLicenseName(usual)),
				})
			: undefined,
		size: 'large',
		value: chapter?.licenseUrl ?? '',
	});
}
