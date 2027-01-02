import {TEXT_EDITOR} from '@/components/Form/editors.js';
import {
	addAbstractField,
	addDataAvailabilityField,
	addFundingStatementField,
	addMetadataFields,
	addPlainLanguageSummaryField,
	addTitleField,
	hasField,
} from '@/pages/workflow/publication/publicationFields.js';
import {addCategoriesField} from '@/pages/workflow/publication/publicationForms.js';
import {hasText} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {getLanguageName, toFormLocales} from '@/utils/languages';

/**
 * The forms of the steps, for WizardForm. They have no button: what is typed is
 * saved a moment later. `wizard`, `submission` and `publication` are as the API
 * gives them.
 */

const InWizard = {isWizard: true};
export const MetadataForTheEditors = [
	'subjects',
	'disciplines',
	'supportingAgencies',
	'coverage',
	'rights',
	'source',
	'type',
];

/** In the languages of the article, starting with its own */
export function initWizardForm(form, id, publication) {
	form.initEmptyForm(id, {
		action: 'emit',
		locales: toFormLocales(publication.languages),
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
	});
	form.addPage('default');
	form.addGroup('default');
}

export function buildDetailsForm(form, {publication}) {
	initWizardForm(form, 'wizardDetails', publication);
	addTitleField(form, publication);
	addMetadataFields(form, publication, {names: ['keywords'], ...InWizard});
	addAbstractField(form, publication);
	addPlainLanguageSummaryField(form, publication, InWizard);
}

export function buildDataAvailabilityForm(form, {publication}) {
	initWizardForm(form, 'wizardDataAvailability', publication);
	addDataAvailabilityField(form, publication, InWizard);
}

export function buildFundingStatementForm(form, {publication}) {
	initWizardForm(form, 'wizardFundingStatement', publication);
	addFundingStatementField(form, publication, InWizard);
}

/** One reference in each line. They are taken apart when they are saved. */
export function buildCitationsForm(form, {publication, citationsText}) {
	initWizardForm(form, 'wizardCitations', publication);
	form.addFieldTextArea('text', {
		label: t('submission.citations'),
		description: t('submission.citations.description'),
		isRequired: publication.requirements.metadata.citations === 'required',
		size: 'large',
		value: citationsText,
	});
}

export function hasForTheEditorsFields(publication, wizard) {
	return (
		!!wizard.categories?.length ||
		MetadataForTheEditors.some((name) => hasField(publication, name, InWizard))
	);
}

export function buildForTheEditorsForm(form, {publication, wizard}) {
	initWizardForm(form, 'wizardForTheEditors', publication);
	addMetadataFields(form, publication, {
		names: MetadataForTheEditors,
		...InWizard,
	});
	addCategoriesField(form, publication, wizard.categories ?? [], {
		description: t('submission.wizard.categories.description'),
	});
}

export function buildCommentsForm(form, {submission, publication}) {
	initWizardForm(form, 'wizardComments', publication);
	form.addFieldRichTextArea('commentsForTheEditors', {
		...TEXT_EDITOR,
		isMultilingual: false,
		label: t('submission.submit.coverNote'),
		description: t('submission.wizard.commentsForTheEditor.description'),
		value: submission.commentsForTheEditors ?? '',
	});
}

/** The question about the language, if there is a choice */
export function addLocaleField({addFieldOptions}, locales, options = {}) {
	if (locales.length < 2) {
		return;
	}
	addFieldOptions('locale', 'radio', {
		label: t('submission.submit.submissionLocale'),
		description: t('submission.submit.submissionLocaleDescription'),
		options: locales.map((locale) => ({
			value: locale,
			label: getLanguageName(locale),
		})),
		isRequired: true,
		value: '',
		...options,
	});
}

/**
 * The question about the section, if there is a choice. What the section wants
 * is said below. `present` is where a draft is now: when that section was
 * closed, there is a choice as soon as there is another, or it can be in none.
 */
export function hasSectionChoice({sections, isSectionRequired}, present) {
	const choices = sections.length + (isSectionRequired ? 0 : 1);
	const isClosed = !!present && !sections.some(({id}) => id === present);

	return choices > 1 || (isClosed && choices > 0);
}

export function addSectionField(
	{addFieldOptions, addFieldHtml},
	choices,
	{present = null, ...options} = {},
) {
	if (!hasSectionChoice(choices, present)) {
		return;
	}
	const {sections, isSectionRequired} = choices;
	addFieldOptions('sectionId', 'radio', {
		label: t('section.section'),
		description: t('author.submit.journalSectionDescription'),
		options: [
			...sections.map(({id, title}) => ({value: id, label: localize(title)})),
			...(isSectionRequired ? [] : [{value: '', label: t('common.none')}]),
		],
		isRequired: isSectionRequired,
		value: sections.some(({id}) => id === present) ? present : '',
		...options,
	});
	sections
		.filter(({policy}) => hasText(localize(policy)))
		.forEach(({id, title, policy}) =>
			addFieldHtml(`sectionPolicy${id}`, {
				label: localize(title),
				description: localize(policy),
				isInert: true,
				showWhen: ['sectionId', id],
			}),
		);
}
