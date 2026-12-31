import {hasText} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {toCategoryOptions} from '@/pages/workflow/publication/categoryOptions.js';

/** HTML, but none for a text that was deleted: editors leave `<p></p>` behind. */
const html = (text) => (hasText(text) ? text : null);
/** Terms such as keywords, in one line */
const terms = (list) =>
	list?.length
		? [list.map(({name}) => name).join(t('common.commaListSeparator'))]
		: [];
const text = (value) => (value ? [value] : []);

/**
 * What the author has entered, to be read again.
 *
 * @param {string|Object} value - Its name in the API, or for that of a plugin the field that asks for it:
 *   `{name, label}`, maybe with `isMultilingual`, `options` and `component`, or with a function `review` that
 *   gets the draft and returns `{html}` or `{lines}` itself
 * @param {string} language
 * @param {Object} draft - The `submission` and `publication`, the `categories` to
 *   choose from, and the lists that are loaded apart: `citationsText`, `dataCitations`, `funders`
 * @return {Object} `{label, html}` or `{label, lines}`, and `emptyText`
 */
export function describeValue(value, language, draft) {
	const {publication} = draft;
	const {name, review, ...field} =
		typeof value === 'string' ? {name: value} : value;
	const localized = publication[name]?.[language];
	const describe =
		Descriptions[name] ??
		(() =>
			describeField(
				field,
				field.isMultilingual ? localized : publication[name],
			));

	return {
		name,
		emptyText: t('common.noneProvided'),
		...describe({localized, ...draft}),
		...review?.(draft),
	};
}

function describeField({label, options, component}, value) {
	if (component?.includes('rich')) {
		return {label, html: html(value)};
	}
	const lines = [value ?? []].flat().filter((single) => single !== '');
	if (!options) {
		return {label, lines};
	}
	const chosen = options.filter((option) => lines.includes(option.value));
	// The person can have written an answer instead of choosing one, such as the address of another license.
	const canBeWritten = options.some(({isInput}) => isInput);

	return {
		label,
		lines:
			canBeWritten && !chosen.length
				? lines
				: chosen.map((option) => option.label),
	};
}

const Descriptions = {
	title: ({localized}) => ({label: t('common.title'), html: html(localized)}),
	keywords: ({localized}) => ({
		label: t('common.keywords'),
		lines: terms(localized),
	}),
	abstract: ({localized}) => ({
		label: t('common.abstract'),
		html: html(localized),
	}),
	plainLanguageSummary: ({localized}) => ({
		label: t('submission.plainLanguageSummary'),
		html: html(localized),
	}),
	dataCitations: ({dataCitations}) => ({
		label: t('submission.dataCitations'),
		lines: dataCitations.map(({title}) => title),
	}),
	dataAvailability: ({localized}) => ({
		label: t('submission.dataAvailability'),
		html: html(localized),
	}),
	citations: ({citationsText}) => ({
		label: t('submission.citations'),
		lines: citationsText
			.split(/\r\n|\r|\n/)
			.map((line) => line.trim())
			.filter(Boolean),
	}),
	funders: ({funders}) => ({
		label: t('submission.funders'),
		lines: funders.map(({displayName}) => displayName),
	}),
	fundingStatement: ({localized}) => ({
		label: t('submission.fundingStatement'),
		html: html(localized),
	}),
	subjects: ({localized}) => ({
		label: t('common.subjects'),
		lines: terms(localized),
	}),
	disciplines: ({localized}) => ({
		label: t('search.discipline'),
		lines: terms(localized),
	}),
	supportingAgencies: ({localized}) => ({
		label: t('submission.supportingAgencies'),
		lines: terms(localized),
	}),
	coverage: ({localized}) => ({
		label: t('manager.setup.metadata.coverage'),
		lines: text(localized),
	}),
	rights: ({localized}) => ({
		label: t('submission.rights'),
		lines: text(localized),
	}),
	source: ({localized}) => ({
		label: t('common.source'),
		lines: text(localized),
	}),
	type: ({localized}) => ({label: t('common.type'), lines: text(localized)}),
	categoryIds: ({publication, categories}) => ({
		label: t('submission.submit.placement.categories'),
		lines: toCategoryOptions(categories, localize)
			.options.filter(({value}) => publication.categoryIds.includes(value))
			.map(({label}) => label),
		emptyText: t('common.noneSelected'),
	}),
	commentsForTheEditors: ({submission}) => ({
		label: t('submission.submit.coverNote'),
		html: html(submission.commentsForTheEditors),
		emptyText: t('common.none'),
	}),
};
