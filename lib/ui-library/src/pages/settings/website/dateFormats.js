import {DateTime} from 'luxon';
import {formatDateWithPhpFormat} from '@/utils/dateUtils';

/** The formats to choose from. Any other is entered as "Custom". */
const CHOICES = {
	dateFormatLong: ['F j, Y', 'F j Y', 'j F Y', 'Y F j'],
	dateFormatShort: ['Y-m-d', 'd-m-Y', 'm/d/Y', 'd.m.Y'],
	timeFormat: ['H:i', 'h:i A', 'g:ia'],
};

/** Those with date and time offer what follows from the date and the time. */
const COMBINED = {
	datetimeFormatLong: ({dateFormatLong, timeFormat}) =>
		`${dateFormatLong} - ${timeFormat}`,
	datetimeFormatShort: ({dateFormatShort, timeFormat}) =>
		`${dateFormatShort} ${timeFormat}`,
};

/** A date or time without a format is written as usual, also within the combined ones. */
const withUsual = (formats, usual) =>
	Object.fromEntries(
		Object.keys(CHOICES).map((name) => [name, formats[name] || usual[name]]),
	);

export const DATE_FIELDS = [...Object.keys(CHOICES), ...Object.keys(COMBINED)];

/**
 * The formats to offer in a language
 *
 * @param {Object} formats - The present ones by name of the field
 * @param {Object} usual - Those of the language, for what is empty
 * @return {Object} Lists of formats by name of the field
 */
export function getChoices(formats, usual = {}) {
	return {
		...CHOICES,
		...Object.fromEntries(
			Object.entries(COMBINED).map(([name, combine]) => [
				name,
				[combine(withUsual(formats, usual))],
			]),
		),
	};
}

/**
 * The formats after one of them has changed: date and time together follow,
 * unless they have a format of their own.
 */
export function followChange(formats, before, usual = {}) {
	const result = {...formats};

	Object.entries(COMBINED).forEach(([name, combine]) => {
		if (formats[name] === combine(withUsual(before, usual))) {
			result[name] = combine(withUsual(formats, usual));
		}
	});

	return result;
}

/** The options of a field, labelled with the present time in each format */
export function getOptions(choices, locale, customLabel) {
	const now = DateTime.now();

	return [
		...choices.map((format) => ({
			value: format,
			label: formatDateWithPhpFormat(now, format, locale) || format,
		})),
		{value: '', isInput: true, label: customLabel},
	];
}
