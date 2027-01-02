import {t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';

/**
 * Lists of ONIX in the language of the interface, by their names, see CodeList.php:
 * `{countries: [{code, name, isDiscontinued}]}`
 */
export async function loadCodeLists(names) {
	const lists = await loadData('codeLists', {names});

	return Object.fromEntries(names.map((name) => [name, lists?.[name] ?? []]));
}

const toLabel = ({code, name, isDiscontinued}) =>
	isDiscontinued
		? `${name}${t('monograph.publicationFormat.onixDeprecated')}`
		: `${name} (${code})`;

/** How a table calls a code. One that is not on the list is shown as it is. */
export function nameOf(list, code) {
	const entry = list.find((entry) => entry.code === code);

	return entry ? toLabel(entry) : (code ?? '');
}

/**
 * The options of a field, by the alphabet and with the discontinued ones at the end
 *
 * @param {Array} list
 * @param {Object} [options]
 * @param {boolean} [options.isOptional] - Whether there is one for no code at all
 * @param {string} [options.emptyLabel] - What this one is called
 * @param {Function} [options.getLabel] - Without it the name and the code
 */
export function toOptions(
	list,
	{isOptional = false, emptyLabel = t('common.none'), getLabel = toLabel} = {},
) {
	const options = list
		.map((entry) => ({entry, value: entry.code, label: getLabel(entry)}))
		.sort(
			(a, b) =>
				a.entry.isDiscontinued - b.entry.isDiscontinued ||
				a.label.localeCompare(b.label),
		)
		.map(({value, label}) => ({value, label}));

	return isOptional ? [{value: null, label: emptyLabel}, ...options] : options;
}
