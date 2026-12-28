import {TEXT_EDITOR} from '@/components/Form/editors.js';
import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';

/**
 * The fields of a version that both the workflow page and the submission wizard
 * have. In the wizard the author is asked only for what the journal wants, and
 * reads what it is about beside the field instead of in a tooltip.
 */

const Vocabularies = [
	'keywords',
	'subjects',
	'disciplines',
	'supportingAgencies',
];

/** Is the field in the form? `requirements.metadata` says what the journal wants. */
export function hasField(publication, name, {isWizard = false} = {}) {
	const requirement = publication.requirements.metadata[name] ?? 'off';
	return isWizard
		? ['requested', 'required'].includes(requirement)
		: requirement !== 'off';
}

function isRequired(publication, name) {
	return publication.requirements.metadata[name] === 'required';
}

function explain(text, {isWizard}) {
	return isWizard ? {description: text} : {tooltip: text};
}

/** One line, in which only single words can be marked */
export function getTitleEditor() {
	return {
		component: 'field-rich-text',
		toolbar: 'formatgroup',
		plugins: [],
	};
}

export function addPrefixField({addFieldText}, publication) {
	addFieldText('prefix', {
		label: t('common.prefix'),
		description: t('common.prefixAndTitle.tip'),
		size: 'small',
		isMultilingual: true,
		value: {...publication.prefix},
	});
}

export function addTitleField({addField}, publication, options = {}) {
	addField('title', {
		...getTitleEditor(),
		label: t('common.title'),
		isMultilingual: true,
		isRequired: true,
		value: {...publication.title},
		...options,
	});
}

export function addSubtitleField({addField}, publication) {
	addField('subtitle', {
		...getTitleEditor(),
		label: t('common.subtitle'),
		isMultilingual: true,
		value: {...publication.subtitle},
	});
}

export function addAbstractField(
	{addFieldRichTextArea},
	publication,
	options = {},
) {
	addFieldRichTextArea('abstract', {
		...TEXT_EDITOR,
		label: t('common.abstract'),
		isRequired: publication.requirements.abstract,
		size: 'large',
		wordLimit: publication.requirements.wordLimit ?? 0,
		value: {...publication.abstract},
		...options,
	});
}

export function addPlainLanguageSummaryField(
	{addFieldRichTextArea},
	publication,
	{isWizard = false, ...options} = {},
) {
	if (hasField(publication, 'plainLanguageSummary', {isWizard})) {
		addFieldRichTextArea('plainLanguageSummary', {
			...TEXT_EDITOR,
			label: t('manager.setup.metadata.plainLanguageSummary'),
			isRequired: isRequired(publication, 'plainLanguageSummary'),
			size: 'large',
			wordLimit: publication.requirements.wordLimit ?? 0,
			value: {...publication.plainLanguageSummary},
			...options,
		});
	}
}

/** The labels and explanations of the fields that journals can switch on */
function getMetadataTexts() {
	return {
		keywords: {
			label: t('common.keywords'),
			text: t('manager.setup.metadata.keywords.description'),
		},
		subjects: {
			label: t('common.subjects'),
			text: t('manager.setup.metadata.subjects.description'),
		},
		disciplines: {
			label: t('search.discipline'),
			text: t('manager.setup.metadata.disciplines.description'),
		},
		supportingAgencies: {
			label: t('submission.supportingAgencies'),
			text: t('manager.setup.metadata.agencies.description'),
		},
		coverage: {
			label: t('manager.setup.metadata.coverage'),
			text: t('manager.setup.metadata.coverage.description'),
		},
		rights: {
			label: t('submission.rights'),
			text: t('manager.setup.metadata.rights.description'),
		},
		source: {
			label: t('common.source'),
			text: t('manager.setup.metadata.source.description'),
		},
		type: {
			label: t('common.type'),
			text: t('manager.setup.metadata.type.description'),
		},
	};
}

/** The terms of one kind in all languages, as the field for them wants them */
export function toSelectedTerms(terms, languages) {
	return Object.fromEntries(
		languages.map((language) => [
			language,
			(terms?.[language] ?? []).map((term) => ({
				value: term,
				label: term.name,
			})),
		]),
	);
}

/**
 * @param {Object} form The functions of useForm()
 * @param {Object} publication
 * @param {Object} options
 * @param {Array<string>} [options.names] Only these, by default all
 * @param {boolean} [options.isWizard]
 */
export function addMetadataFields(
	{addFieldControlledVocab, addFieldText},
	publication,
	{names, isWizard = false, ...options} = {},
) {
	const texts = getMetadataTexts();
	Object.keys(texts)
		.filter((name) => !names || names.includes(name))
		.filter((name) => hasField(publication, name, {isWizard}))
		.forEach((name) => {
			const field = {
				label: texts[name].label,
				...explain(texts[name].text, {isWizard}),
				isMultilingual: true,
				isRequired: isRequired(publication, name),
				...options,
			};
			if (!Vocabularies.includes(name)) {
				addFieldText(name, {
					...field,
					size: 'large',
					value: {...publication[name]},
				});
				return;
			}

			const selected = toSelectedTerms(
				publication[name],
				publication.languages,
			);
			addFieldControlledVocab(name, {
				...field,
				apiUrl: useUrl('termSuggestions', {vocabulary: name}).apiUrl.value,
				selectedLabel: t('common.selectedPrefix'),
				selected,
				value: Object.fromEntries(
					Object.entries(selected).map(([language, terms]) => [
						language,
						terms.map(({value}) => value),
					]),
				),
			});
		});
}

/** Journals that number their articles instead of printing them in issues */
export function addArticleNumberField({addFieldText}, publication) {
	if (publication.requirements.articleNumber) {
		addFieldText('articleNumber', {
			label: t('submission.articleNumber'),
			tooltip: t('submission.articleNumber.description'),
			value: publication.articleNumber,
		});
	}
}

export function addPublisherIdField({addFieldText}, publication) {
	if (publication.requirements.publisherId) {
		addFieldText('publisherId', {
			label: t('submission.publisherId'),
			tooltip: t('submission.publisherId.description'),
			value: publication.publisherId,
		});
	}
}

export function addDataAvailabilityField(
	{addFieldRichTextArea},
	publication,
	{isWizard = false, ...options} = {},
) {
	if (hasField(publication, 'dataAvailability', {isWizard})) {
		addFieldRichTextArea('dataAvailability', {
			label: t('submission.dataAvailability'),
			description: t('manager.setup.metadata.dataAvailability.description'),
			isMultilingual: true,
			isRequired: isRequired(publication, 'dataAvailability'),
			value: {...publication.dataAvailability},
			...options,
		});
	}
}

export function addFundingStatementField(
	{addFieldRichTextArea},
	publication,
	{isWizard = false, ...options} = {},
) {
	if (hasField(publication, 'fundingStatement', {isWizard})) {
		addFieldRichTextArea('fundingStatement', {
			label: t('submission.fundingStatement'),
			description: t('manager.setup.metadata.fundingStatement.description'),
			isMultilingual: true,
			isRequired: isRequired(publication, 'fundingStatement'),
			value: {...publication.fundingStatement},
			...options,
		});
	}
}

export function getUpdateTypes() {
	return [
		{value: 'addendum', label: t('publication.updateType.addendum')},
		{value: 'clarification', label: t('publication.updateType.clarification')},
		{value: 'correction', label: t('publication.updateType.correction')},
		{value: 'corrigendum', label: t('publication.updateType.corrigendum')},
		{value: 'erratum', label: t('publication.updateType.erratum')},
		{
			value: 'expressionOfConcern',
			label: t('publication.updateType.expressionOfConcern'),
		},
		{value: 'newEdition', label: t('publication.updateType.newEdition')},
		{value: 'newVersion', label: t('publication.updateType.newVersion')},
		{
			value: 'partialRetraction',
			label: t('publication.updateType.partialRetraction'),
		},
		{value: 'removal', label: t('publication.updateType.removal')},
		{value: 'retraction', label: t('publication.updateType.retraction')},
		{value: 'withdrawal', label: t('publication.updateType.withdrawal')},
	];
}
