import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {
	citationSourceTypes,
	citationTypes,
	toTypeOptions,
} from './citations.js';

/**
 * To add references to those that are there, one in each line
 *
 * @param {Object} form - The functions of useForm()
 * @param {string} path - Of the references in the API
 * @param {Array} duplicates - What was left out the last time, to be seen
 */
export function buildAddCitationsForm(
	{form, initEmptyForm, addPage, addGroup, addFieldTextArea},
	path,
	duplicates = [],
) {
	initEmptyForm('addCitations', {
		action: useUrl(path).apiUrl.value,
		method: 'POST',
		spacingVariant: 'fullWidth',
	});
	addPage('default', {submitButton: {label: t('common.add')}});
	addGroup('default');
	addFieldTextArea('text', {
		label: t('submission.citations'),
		description: t('submission.citations.structured.description'),
		size: 'small-height',
		isRequired: true,
		value: duplicates.join('\n'),
	});
	if (duplicates.length) {
		form.value.errors = {
			text: [t('submission.citations.structured.addRaw.partialSuccess')],
		};
	}
}

export function buildCitationForm(
	{
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldTextArea,
		addFieldDate,
		addFieldSelect,
		addField,
		setValues,
	},
	path,
	{authors, ...citation},
	{isStructured},
) {
	initEmptyForm('citation', {
		action: useUrl(`${path}/${citation.id}`).apiUrl.value,
		method: 'PATCH',
		spacingVariant: 'fullWidth',
		toRequest: ({authors, ...values}) => ({
			...values,
			...(authors && {
				authors: authors.filter(({givenName, familyName, orcid}) =>
					[givenName, familyName, orcid].some(Boolean),
				),
			}),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('citation');
	addFieldTextArea('rawCitation', {
		groupId: 'citation',
		label: t('submission.citations.structured.label.rawCitation'),
		isRequired: true,
		value: citation.rawCitation,
	});
	if (!isStructured) {
		return;
	}

	addGroup('article', {
		label: t('submission.citations.structured.header.article'),
	});
	addGroup('journal', {
		label: t('submission.citations.structured.header.journal'),
	});

	const article = {groupId: 'article', size: 'large', value: ''};
	const journal = {groupId: 'journal', size: 'large', value: ''};

	addFieldText('doi', {
		label: t('submission.citations.structured.label.doi'),
		description: t('submission.citations.structured.description.doi'),
		...article,
	});
	addFieldText('url', {
		label: t('submission.citations.structured.label.url'),
		...article,
	});
	addFieldText('urn', {
		label: t('submission.citations.structured.label.urn'),
		...article,
	});
	addFieldText('arxiv', {
		label: t('submission.citations.structured.label.arxiv'),
		description: t('submission.citations.structured.description.arxiv'),
		...article,
	});
	addFieldText('handle', {
		label: t('submission.citations.structured.label.handle'),
		description: t('submission.citations.structured.description.handle'),
		...article,
	});
	addFieldText('title', {
		label: t('submission.citations.structured.label.title'),
		...article,
	});
	addField('authors', {
		groupId: 'article',
		component: 'field-authors',
		label: t('submission.citations.structured.header.authors'),
		value: authors ?? [],
	});

	addFieldText('sourceName', {
		label: t('submission.citations.structured.label.sourceName'),
		...journal,
	});
	addFieldText('sourceIssn', {
		label: t('submission.citations.structured.label.sourceIssn'),
		...journal,
	});
	addFieldText('sourceHost', {
		label: t('submission.citations.structured.label.sourceHost'),
		...journal,
	});
	addFieldSelect('sourceType', {
		groupId: 'journal',
		label: t('submission.citations.structured.label.sourceType'),
		options: [{value: null, label: ''}, ...toTypeOptions(citationSourceTypes)],
		value: null,
	});
	addFieldDate('publicationDate', {
		groupId: 'journal',
		label: t('submission.citations.structured.label.date'),
		value: null,
	});
	addFieldSelect('type', {
		groupId: 'journal',
		label: t('submission.citations.structured.label.type'),
		options: [{value: null, label: ''}, ...toTypeOptions(citationTypes)],
		value: null,
	});
	for (const [name, label] of [
		['volume', t('submission.citations.structured.label.volume')],
		['issue', t('submission.citations.structured.label.issue')],
		['firstPage', t('submission.citations.structured.label.firstPage')],
		['lastPage', t('submission.citations.structured.label.lastPage')],
	]) {
		addFieldText(name, {groupId: 'journal', label, value: ''});
	}

	setValues(citation);
}
