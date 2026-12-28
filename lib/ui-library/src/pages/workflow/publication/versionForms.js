import {t} from '@/utils/i18n';
import {getLanguageName, toFormLocales} from '@/utils/languages';
import {sendForm} from '@/utils/sendForm.js';
import {afterChange} from './formReactions.js';
import {addIssueFields, toIssueRequest} from './issueFields.js';
import {
	addAbstractField,
	addDataAvailabilityField,
	addFundingStatementField,
	addMetadataFields,
	addPlainLanguageSummaryField,
	addTitleField,
} from './publicationFields.js';
import {addUpdateFields} from './publicationForms.js';
import {canBeMinor, getSignificance} from './versionNumbers.js';

/** The forms about a version as a whole: a new one, before publishing, and its language. */

/**
 * What the version is, and whether it is only a small correction
 *
 * @param {Object} form - The functions of useForm()
 * @param {Array} versions - What it can become, from the API
 * @param {Object} values - `versionStage`, `isMinor`
 * @param {Object} options - For the field of the stage; `showWhen` is for both
 */
function addVersionFields(form, versions, {versionStage, isMinor}, options) {
	const getSignificances = (stage) => [
		{value: 'major', label: t('publication.revisionSignificance.major')},
		{
			value: 'minor',
			label: t('publication.revisionSignificance.minor'),
			disabled: !canBeMinor(versions, stage),
		},
	];

	/** With the letters that stand in the name of a version */
	const withCode = (name, code) =>
		t('common.withParenthesis', {item: name, inParenthesis: code});

	form.addFieldSelect('versionStage', {
		label: t('publication.versionStage.label'),
		description: t('publication.versionStage.description'),
		options: [
			{
				value: 'authorOriginal',
				label: withCode(t('publication.versionStage.authorOriginal'), 'AO'),
			},
			{
				value: 'underReview',
				label: withCode(
					t('publication.versionStage.publishedManuscriptUnderReview'),
					'PMUR',
				),
			},
			{
				value: 'versionOfRecord',
				label: withCode(t('publication.versionStage.versionOfRecord'), 'VoR'),
			},
		],
		size: 'large',
		value: versionStage,
		...options,
	});
	form.addFieldSelect('significance', {
		label: t('publication.revisionSignificance.label'),
		description: t('publication.revisionSignificance.description'),
		options: getSignificances(versionStage),
		size: 'large',
		value: getSignificance(versions, versionStage, isMinor),
		isRequired: options?.isRequired,
		showWhen: options?.showWhen,
	});

	let stageBefore = versionStage;
	let wantsMinor = isMinor;
	afterChange(form, () => {
		const stage = form.getValue('versionStage');
		const field = form.getField('significance');
		if (stage === stageBefore) {
			wantsMinor = field.value ? field.value === 'minor' : wantsMinor;
			return;
		}
		stageBefore = stage;
		field.options = getSignificances(stage);
		field.value = getSignificance(versions, stage, wantsMinor);
		form.removeFieldError('significance');
	});
}

function toVersionRequest({versionStage, significance}) {
	return {versionStage, isMinor: significance === 'minor'};
}

/** A new version is a copy of another one, usually of the latest. */
export function buildNewVersionForm(form, {submission, versions}) {
	initVersionForm(form, 'newVersion', (values) =>
		createVersion(submission, values),
	);
	addNewVersionFields(form, {submission, versions});
}

const newVersion = 'create';

/**
 * To which version the text of a file goes
 *
 * @param {Array|null} options.versions - What a new version can become, or null if there can be none
 */
export function buildSendToEditorForm(form, {submission, versions}) {
	initVersionForm(form, 'sendToEditor', ({sendToVersion, ...values}) =>
		sendToVersion === newVersion
			? createVersion(submission, values)
			: {data: {id: sendToVersion}},
	);
	form.addFieldSelect('sendToVersion', {
		label: t('publication.sendToTextEditor.label'),
		options: [
			...(versions
				? [{value: newVersion, label: t('publication.createVersion')}]
				: []),
			// The text of what is online stays as it is.
			...toVersionOptions(
				submission.publications.filter(({status}) => status !== 'published'),
			),
		],
		size: 'large',
		isRequired: true,
	});
	if (versions) {
		addNewVersionFields(
			form,
			{submission, versions},
			{showWhen: ['sendToVersion', newVersion]},
		);
	}
}

function initVersionForm(form, id, customSubmit, options) {
	form.initEmptyForm(id, {
		showErrorFooter: false,
		spacingVariant: 'fullWidth',
		customSubmit,
		...options,
	});
	form.addPage('default', {
		submitButton: {label: t('common.confirm')},
		cancelButton: {label: t('common.cancel')},
	});
	form.addGroup('default');
}

function createVersion(submission, {versionSource, ...values}) {
	return sendForm(
		`submissions/${submission.id}/publications/${versionSource}/versions`,
		'POST',
		{...toVersionRequest(values), versionStage: values.versionStage || null},
	);
}

function toVersionOptions(publications) {
	return publications.map(({id, versionName}) => ({
		value: id,
		label: versionName,
	}));
}

function addNewVersionFields(form, {submission, versions}, options) {
	form.addFieldSelect('versionSource', {
		label: t('publication.versionSource.create.label'),
		description: t('publication.versionSource.create.description'),
		options: toVersionOptions(submission.publications),
		size: 'large',
		isRequired: true,
		value: submission.publications.at(-1).id,
		...options,
	});
	addVersionFields(
		form,
		versions,
		{versionStage: submission.publications.at(-1).versionStage, isMinor: true},
		options,
	);
}

/** What should be decided before a version is published */
export async function buildPublishingForm(
	form,
	{submission, publication, publishing},
) {
	const path = `submissions/${submission.id}/publications/${publication.id}`;

	initVersionForm(form, 'publishingDetails', submit, {
		locales: toFormLocales(publication.languages),
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
	});

	const {versionStage, versionMinor} = publication;
	if (publication.can.number) {
		addVersionFields(
			form,
			publishing.versions,
			{versionStage, isMinor: !versionStage || versionMinor > 0},
			{
				label: t('publication.scheduledForPublication.versionStage.label'),
				description: t(
					'publication.scheduledForPublication.versionStage.description',
				),
				isRequired: true,
			},
		);
	}
	await addUpdateFields(form, submission, publication);
	await addIssueFields(form, publication, {isRequired: true});

	// Without issues there is nothing to choose, but it is saved that somebody has looked at it.
	const hasIssues = publishing.issueAssignments.some(
		({value}) => value !== 'noIssue',
	);

	async function submit({versionStage: stage, significance, ...values}) {
		const isNumbered =
			stage === versionStage && (significance === 'minor') === versionMinor > 0;

		return sendForm(path, 'PATCH', {
			...toIssueRequest(
				hasIssues ? values : {...values, issueAssignment: 'noIssue'},
			),
			...(stage &&
				!isNumbered && {
					version: toVersionRequest({versionStage: stage, significance}),
				}),
		});
	}
}

/**
 * The language of an article, with what the article has to have in it
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object} options.submission
 * @param {Object} options.publication
 * @param {Array} options.locales - Codes of the languages to choose from
 */
export function buildLanguageForm(form, {submission, publication, locales}) {
	const others = locales.filter((locale) => locale !== submission.locale);
	const path = `submissions/${submission.id}/language`;

	form.initEmptyForm('submissionLanguage', {customSubmit: submit});
	form.addPage('default', {
		submitButton: {label: t('common.confirm')},
		cancelButton: {label: t('common.cancel')},
	});
	form.addGroup('language');
	form.addGroup('metadata', {showWhen: ['locale', others]});

	form.addFieldOptions('locale', 'radio', {
		groupId: 'language',
		label: t('submission.submit.submissionLocale'),
		description: t(
			'submission.list.changeSubmissionLanguage.languageDescription',
		),
		options: [submission.locale, ...others].map((locale) => ({
			value: locale,
			label: getLanguageName(locale),
		})),
		isRequired: true,
		value: submission.locale,
	});

	const options = {groupId: 'metadata'};
	form.addFieldHtml('metadataDescription', {
		...options,
		description: t(
			'submission.list.changeSubmissionLanguage.metadataDescription',
		),
		isInert: true,
	});
	addTitleField(form, publication, options);
	addAbstractField(form, publication, options);
	const required = Object.keys(publication.requirements.metadata).filter(
		(name) => publication.requirements.metadata[name] === 'required',
	);
	addMetadataFields(
		form,
		{...publication, languages: [...publication.languages, ...locales]},
		{names: required, ...options},
	);
	for (const [name, add] of [
		['plainLanguageSummary', addPlainLanguageSummaryField],
		['dataAvailability', addDataAvailabilityField],
		['fundingStatement', addFundingStatementField],
	]) {
		if (required.includes(name)) {
			add(form, publication, options);
		}
	}

	// The fields are for one language at a time, the chosen one.
	let shown = null;
	const show = () => {
		const locale = form.getValue('locale');
		if (shown === locale) {
			return;
		}
		shown = locale;
		const language = getLanguageName(locale);
		Object.assign(form.form.value, {
			supportedFormLocales: toFormLocales([locale]),
			primaryLocale: locale,
			visibleLocales: [locale],
		});
		form.getField('title').description = t(
			'submission.list.changeSubmissionLanguage.metadataDescription.title',
			{language},
		);
		// Not beside a mark that it is required.
		form.getField('abstract').description = form.getField('abstract').isRequired
			? undefined
			: t(
					'submission.list.changeSubmissionLanguage.metadataDescription.abstract',
					{language},
				);
	};
	show();
	afterChange(form, show);

	async function submit({locale, ...values}) {
		const texts = Object.fromEntries(
			Object.entries(values).map(([name, value]) => [name, value?.[locale]]),
		);
		const {data, validationError} = await sendForm(path, 'PUT', {
			locale,
			...(locale === submission.locale ? {} : texts),
		});
		return {
			data,
			validationError: validationError && {
				...validationError,
				errors: Object.fromEntries(
					Object.entries(validationError.errors).map(([name, messages]) => [
						name in texts ? `${name}.${locale}` : name,
						messages,
					]),
				),
			},
		};
	}
}
