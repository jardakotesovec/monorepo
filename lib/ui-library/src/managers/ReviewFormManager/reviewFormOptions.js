/**
 * The options of a question. The API has one object per option, `[{en: 'Yes', fr_CA: 'Oui'}]`;
 * the form has one list per language, `{en: ['Yes'], fr_CA: ['Oui']}`, all of the same length.
 */

/** @returns {Object} What the form shows */
export function toTextsByLocale(options, locales) {
	return Object.fromEntries(
		locales.map((locale) => [
			locale,
			options.map((option) => option[locale] ?? ''),
		]),
	);
}

/** @returns {Array<Object>} What the API takes, without options that were left empty */
export function toOptions(texts) {
	const locales = Object.keys(texts ?? {});

	return (texts?.[locales[0]] ?? [])
		.map((_, index) =>
			Object.fromEntries(
				locales.map((locale) => [locale, texts[locale][index]?.trim() ?? '']),
			),
		)
		.filter((option) => Object.values(option).some(Boolean));
}

/** Does the same with the list of every language. */
function mapLists(texts, change) {
	return Object.fromEntries(
		Object.entries(texts).map(([locale, list]) => [locale, change([...list])]),
	);
}

export function addOption(texts) {
	return mapLists(texts, (list) => [...list, '']);
}

export function removeOption(texts, index) {
	return mapLists(texts, (list) => list.toSpliced(index, 1));
}

/** The option stays where it is if there is no such place. */
export function moveOption(texts, from, to) {
	return mapLists(texts, (list) =>
		to < 0 || to >= list.length
			? list
			: list.toSpliced(from, 1).toSpliced(to, 0, list[from]),
	);
}
