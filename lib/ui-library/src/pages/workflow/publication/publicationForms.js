import {app} from '@/app/app.js';
import {useInsertSummaryOfChangesContent} from '@/composables/useInsertSummaryOfChangesContent';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {toCategoryOptions} from './categoryOptions.js';
import {addReviewRoundsField} from './reviewRoundsField.js';
import {loadData} from '@/utils/loadData.js';
import {
	addAbstractField,
	addArticleNumberField,
	addDataAvailabilityField,
	addFundingStatementField,
	addMetadataFields,
	addPublisherIdField,
	addPlainLanguageSummaryField,
	addPrefixField,
	addSubtitleField,
	addTitleField,
	getUpdateTypes,
} from './publicationFields.js';
import {getLicenseName} from '@/utils/licenses';
import {hasReviews} from '@/utils/stages';

/**
 * The forms of the publication part of the workflow page, for PublicationForm.
 * Each function gets the functions of useForm(), and the submission and version
 * as the API gives them.
 */

/** A form in the languages of the article. Without the right to change it only shows the values. */
export function initPublicationForm(form, id, publication, options = {}) {
	const canUpdate = publication.can.update;

	form.initEmptyForm(id, {
		action: useUrl(
			`submissions/${publication.submissionId}/publications/${publication.id}`,
		).apiUrl.value,
		method: 'PATCH',
		locales: toFormLocales(publication.languages),
		...options,
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
		displayOnly: !canUpdate,
	});
	form.addPage(
		'default',
		canUpdate ? {submitButton: {label: t('common.save')}} : {},
	);
}

export function buildTitleAbstractForm(form, {publication}) {
	initPublicationForm(form, 'publicationTitleAbstract', publication);
	form.addGroup('default');
	addPrefixField(form, publication);
	addTitleField(form, publication);
	addSubtitleField(form, publication);
	addAbstractField(form, publication);
	addPlainLanguageSummaryField(form, publication);
}

export function buildMetadataForm(form, {publication}) {
	initPublicationForm(form, 'publicationMetadata', publication);
	form.addGroup('default');
	addMetadataFields(form, publication);
	addArticleNumberField(form, publication);
	addPublisherIdField(form, publication);
}

export function buildDataAvailabilityForm(form, {publication}) {
	initPublicationForm(form, 'publicationDataAvailability', publication);
	form.addGroup('default');
	addDataAvailabilityField(form, publication);
}

export function buildFundingStatementForm(form, {publication}) {
	initPublicationForm(form, 'publicationFundingStatement', publication);
	form.addGroup('default');
	addFundingStatementField(form, publication);
}

/** What is empty is filled in when the version is published, so it is locked until somebody wants something else. */
export function buildLicenseForm(form, {publication}) {
	const {defaultRights} = publication;
	const isFilled = (value) =>
		value && (typeof value !== 'object' || Object.values(value).some(Boolean));
	const override = (name) => ({
		value: publication[name],
		optIntoEdit: publication.can.update && !isFilled(publication[name]),
		optIntoEditLabel: t('common.override'),
	});

	initPublicationForm(form, 'publicationLicense', publication);
	form.addGroup('default');
	form.addFieldText('copyrightHolder', {
		label: t('submission.copyrightHolder'),
		description: isFilled(publication.copyrightHolder)
			? undefined
			: t('submission.copyrightHolder.description', {
					copyright: escapeHtml(localize(defaultRights.copyrightHolder)),
				}),
		isMultilingual: true,
		...override('copyrightHolder'),
		value: {...publication.copyrightHolder},
	});
	form.addFieldText('copyrightYear', {
		label: t('submission.copyrightYear'),
		description: isFilled(publication.copyrightYear)
			? undefined
			: defaultRights.copyrightYearBasis === 'issue'
				? t('publication.copyrightYearBasis.issueDescription')
				: t('publication.copyrightYearBasis.submissionDescription'),
		...override('copyrightYear'),
	});
	form.addFieldText('licenseUrl', {
		label: t('submission.licenseURL'),
		description:
			defaultRights.licenseUrl && !publication.licenseUrl
				? t('submission.license.description', {
						licenseUrl: escapeHtml(defaultRights.licenseUrl),
						licenseName: escapeHtml(getLicenseName(defaultRights.licenseUrl)),
					})
				: undefined,
		size: 'large',
		...override('licenseUrl'),
		optIntoEdit:
			publication.can.update &&
			!!defaultRights.licenseUrl &&
			!publication.licenseUrl,
	});
}

/** The settings of a version: where it belongs, when it was published, how it differs from others */
export async function buildIssueForm(form, {submission, publication}) {
	initPublicationForm(form, 'publicationIssue', publication, {
		toRequest: ({isOpenAccess, ...values}) => ({
			...app.toPublishingRequest(values, null),
			...(isOpenAccess !== undefined && {
				access: isOpenAccess ? 'open' : 'asIssue',
			}),
		}),
	});
	form.addGroup('placement', {label: t('publication.placement')});
	form.addGroup('publicationTiming', {
		label: t('publication.publicationTiming'),
	});
	form.addGroup('versionAndUpdates', {
		label: t('publication.versionAndUpdates'),
	});
	form.addGroup('display', {label: t('publication.display')});
	form.addGroup('access', {label: t('publication.access')});

	const [sections, categories] = await Promise.all([
		loadData('sections'),
		useSessionStore().can('useEditorialTools') && loadData('categories'),
		app.addPublishingFields(form, publication, {groupId: 'placement'}),
	]);

	addSectionField(form, publication, sections ?? [], {groupId: 'placement'});
	addCategoriesField(form, publication, categories || [], {
		groupId: 'placement',
		description: t('publication.categories.description'),
	});

	addPublicationDateField(form, publication, {groupId: 'publicationTiming'});
	await addUpdateFields(form, submission, publication, {
		groupId: 'versionAndUpdates',
	});

	addCoverImageField(form, publication, {groupId: 'display'});
	form.addFieldText('pages', {
		groupId: 'display',
		label: t('editor.issues.pages'),
		description: t('publication.pages.description'),
		size: 'large',
		value: publication.pages,
	});
	addUrlPathField(form, publication, {groupId: 'access'});
	if (publication.requirements.access) {
		form.addFieldOptions('isOpenAccess', 'checkbox', {
			groupId: 'access',
			label: t('editor.issues.openAccess'),
			options: [
				{value: true, label: t('publication.access.openAccess.description')},
			],
			value: publication.access === 'open',
		});
	}

	addIdentityField(form, publication);
}

/** The fields of this form one by one, for the applications that put them together in another way */
export function addSectionField(form, publication, sections, options = {}) {
	form.addFieldSelect('sectionId', {
		label: t('section.section'),
		description: t('publication.section.description'),
		options: sections.map(({id, title, isInactive}) => ({
			value: id,
			label: isInactive
				? t('publication.inactiveSection', {section: localize(title)})
				: localize(title),
		})),
		size: 'large',
		value: publication.sectionId,
		...options,
	});
}

export function addPublicationDateField(form, publication, options = {}) {
	form.addFieldDate('publicationDate', {
		label: t('publication.publicationDate'),
		description: t('publication.datePublished.description'),
		size: 'large',
		value: publication.publicationDate,
		...options,
	});
}

export function addCoverImageField(form, publication, options = {}) {
	form.addFieldUploadImage('coverImage', {
		label: t('editor.article.coverImage'),
		description: t('publication.coverImage.description'),
		isMultilingual: true,
		value: {...publication.coverImage},
		...options,
	});
}

export function addUrlPathField(form, publication, options = {}) {
	form.addFieldText('urlPath', {
		label: t('publication.urlPath'),
		description: t('publication.publicationSettings.urlPath.description'),
		size: 'large',
		value: publication.urlPath,
		...options,
	});
}

/** Why there is this version, also asked before it is published */
export async function addUpdateFields(
	form,
	submission,
	publication,
	options = {},
) {
	form.addFieldSelect('updateType', {
		label: t('publication.updateType.label'),
		description: t('publication.updateType.description'),
		options: getUpdateTypes(),
		size: 'large',
		value: publication.updateType,
		...options,
	});
	await addReviewRoundsField(form, submission, publication, options);
	form.addFieldRichTextArea('summaryOfChanges', {
		label: t('submission.form.summaryOfChanges'),
		description: t('publication.summaryOfChanges.description'),
		isMultilingual: true,
		value: {...publication.summaryOfChanges},
		...options,
	});
	// What the authors wrote about their revisions
	if (hasReviews()) {
		useInsertSummaryOfChangesContent(form, 'summaryOfChanges', submission);
	}
}

export function addCategoriesField(
	{addField},
	publication,
	categories,
	field = {},
) {
	if (!categories.length) {
		return;
	}
	const {options, items} = toCategoryOptions(categories, localize);
	addField('categoryIds', {
		component: 'field-autosuggest-preset',
		label: t('submission.submit.placement.categories'),
		options,
		value: publication.categoryIds,
		selected: options.filter(({value}) =>
			publication.categoryIds.includes(value),
		),
		selectedLabel: t('common.selectedPrefix'),
		vocabularies: [
			{
				addButtonLabel: t('manager.selectCategories'),
				modalTitleLabel: t('manager.selectCategories'),
				items,
			},
		],
		...field,
	});
}

/** What the journal was called when this was published. It stays as it was. */
function addIdentityField({addGroup, addFieldHtml}, publication) {
	const items = [
		[t('manager.setup.contextTitle'), localize(publication.journalName)],
		[
			t('manager.setup.journalAbbreviation'),
			localize(publication.journalAbbreviation),
		],
		[t('manager.setup.onlineIssn'), publication.onlineIssn],
		[t('manager.setup.printIssn'), publication.printIssn],
		[t('manager.setup.publisher'), publication.publisher],
		[t('manager.setup.publisherLocation'), publication.publisherLocation],
	].filter(([, value]) => value);
	if (!items.length) {
		return;
	}

	addGroup('journalIdentity', {label: t('publication.identity')});
	addFieldHtml('journalIdentity', {
		groupId: 'journalIdentity',
		label: t('publication.journalIdentity'),
		description: `${t('publication.identityAtPublication.description')}<ul>${items
			.map(
				([label, value]) =>
					`<li><strong>${escapeHtml(t('semicolon', {label}))}</strong> ${escapeHtml(value)}</li>`,
			)
			.join('')}</ul>`,
		isInert: true,
	});
}
