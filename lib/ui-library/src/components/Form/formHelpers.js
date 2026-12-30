import {structuredErrors} from '@/composables/useForm';
import {t} from '@/utils/i18n';

/**
 * Whether a field or a group has to be shown, by its `showWhen` and the values of
 * the fields. What depends on a field that is hidden itself is hidden with it.
 */
function isShownWhen(showWhen, fields) {
	if (showWhen === undefined) {
		return true;
	}
	const [name, expected] = [showWhen].flat(1);
	const field = fields.find((field) => field.name === name);
	if (!field || !isShownWhen(field.showWhen, fields)) {
		return false;
	}
	if (typeof showWhen === 'string') {
		return !!field.value;
	}
	return Array.isArray(expected)
		? expected.includes(field.value)
		: field.value === expected;
}

export const shouldShowFieldWithinGroup = ({showWhen}, fields) =>
	isShownWhen(showWhen, fields);

export const shouldShowGroup = ({showWhen}, fields) =>
	isShownWhen(showWhen, fields);

/** Whether the group is shown, and the field in it */
export function shouldShowField(field, fields, groups) {
	const group = groups.find((group) => group.id === field.groupId);

	return (
		shouldShowGroup(group, fields) && shouldShowFieldWithinGroup(field, fields)
	);
}

/**
 * Require when a field value
 *
 * @param {Boolean|Array} requireValue Require value
 * @param {Object} fields All form fields
 * @return {Boolean}
 */

export function requireWhen(requireValue, fields) {
	if (!Array.isArray(requireValue)) return requireValue;

	const [whenFieldName, whenValues] = requireValue;
	const val = fields.find((field) => field.name === whenFieldName)?.value;

	return whenValues.includes(val);
}

function isEmpty(value) {
	return (
		!value || (typeof value === 'object' && Object.values(value).every(isEmpty))
	);
}

const isMissing = (value) =>
	!value && typeof value !== 'number'
		? true
		: Array.isArray(value) && !value.length;

/**
 * What has to be corrected before the form is sent
 *
 * A field with a part that has to be finished before it can be saved sets its
 * prop `unfinished` to a message, with the event `change`.
 *
 * @param {Array} fields All form fields
 * @param {Array} groups All form groups
 * @param {string} primaryLocale Only this language is required.
 * @return {Object} The messages, by the name of the field
 */
export function validateForm(fields, groups, primaryLocale) {
	const errors = {};
	const required = [t('validator.required')];

	fields
		.filter((field) => shouldShowField(field, fields, groups))
		.forEach(({name, value, isRequired, isMultilingual, unfinished}) => {
			if (
				requireWhen(isRequired, fields) &&
				isMissing(isMultilingual ? value[primaryLocale] : value)
			) {
				errors[name] = isMultilingual ? {[primaryLocale]: required} : required;
			}
			if (unfinished) {
				errors[name] = [unfinished];
			}
		});

	return errors;
}

/**
 * The fields after one of them was changed
 *
 * @param {Array} fields All form fields
 * @param {string} name The field to change
 * @param {string} prop What to change of it, mostly its `value`
 * @param {*} value
 * @param {string} [localeKey] The language, if it is not all of it that changes
 * @return {Array}
 */
export function changeField(fields, name, prop, value, localeKey) {
	return fields.map((field) => {
		if (field.name === name) {
			// A new object for a language: the present one can belong to what is being
			// edited, e.g. a row of a list, which changes only when the form was saved.
			field[prop] = localeKey ? {...field[prop], [localeKey]: value} : value;
		}
		return field;
	});
}

/** The names of the fields with errors, as they stand in the form */
export function getErrorNames(errors, fields) {
	const position = (name) => {
		const index = fields.findIndex((field) => field.name === name);
		return index === -1 ? fields.length : index;
	};
	return Object.keys(errors).sort((a, b) => position(a) - position(b));
}

/** The one after the given one, and after the last the first again */
export const getNextError = (names, name) =>
	names[(names.indexOf(name) + 1) % names.length];

/**
 * The errors that are left when a field was changed. Another field may no
 * longer be required because of the change: being empty is no error then.
 *
 * @param {Object} errors
 * @param {string} name The field that was changed
 * @param {string} [localeKey] The language that was changed
 * @param {Array} fields All form fields, after the change
 * @return {Object}
 */
export function errorsAfterChange(errors, name, localeKey, fields) {
	const left = {...errors};
	delete left[name];

	if (localeKey && errors[name]?.constructor === Object) {
		const others = {...errors[name]};
		delete others[localeKey];
		if (Object.keys(others).length) {
			left[name] = others;
		}
	}

	fields
		.filter(
			(field) =>
				left[field.name] &&
				Array.isArray(field.isRequired) &&
				!requireWhen(field.isRequired, fields) &&
				isEmpty(field.value),
		)
		.forEach((field) => delete left[field.name]);

	return left;
}

/** Sets or takes away the messages of a field in the given object. Those in other languages stay. */
export function setMessages(errors, name, messages, localeKey) {
	const others =
		localeKey && errors[name]?.constructor === Object ? {...errors[name]} : {};

	if (messages?.length) {
		errors[name] = localeKey ? {...others, [localeKey]: messages} : messages;
		return errors;
	}
	delete others[localeKey];
	if (Object.keys(others).length) {
		errors[name] = others;
	} else {
		delete errors[name];
	}
	return errors;
}

/**
 * The first message about a field, which has them by language, or by row and column
 *
 * @param {string|Array|Object|null} error
 * @return {string|undefined}
 */
export function firstMessage(error) {
	if (typeof error === 'string') {
		return error;
	}
	for (const part of Object.values(error ?? {})) {
		const message = firstMessage(part);
		if (message) {
			return message;
		}
	}
}

/**
 * What the API takes for a file: the new upload, not the description of the
 * present file. Without a change there is nothing to send.
 */
function toFile(value) {
	if (!value) {
		return null;
	}

	return value.uploadId ? {uploadId: value.uploadId} : undefined;
}

/** An image has a text for those who do not see it, which can change alone. */
function toImage(value) {
	if (!value) {
		return null;
	}
	const {uploadId, altText} = value;

	return {
		...(uploadId && {uploadId}),
		...(altText !== undefined && {altText}),
	};
}

const CONVERSIONS = {
	'field-upload': toFile,
	'field-upload-image': toImage,
};

/**
 * The values of a form as the API takes them
 *
 * @param {Array} fields All form fields
 * @param {Array} locales The languages of the form, `[{key, label}]`
 * @return {Object}
 */
export function toRequestValues(fields, locales = []) {
	const values = {};

	fields
		.filter((field) => !field.isInert)
		.forEach((field) => {
			const convert = CONVERSIONS[field.component] ?? ((value) => value);

			if (!field.isMultilingual) {
				values[field.name] = convert(field.value);
				return;
			}

			const translations = locales
				.filter(({key}) => field.value && key in field.value)
				.map(({key}) => [key, convert(field.value[key])]);
			if (translations.length) {
				values[field.name] = Object.fromEntries(translations);
			}
		});

	return values;
}

/** Fields with a table, which show a message beside the box that it is about */
const componentsWithRows = [
	'field-affiliations',
	'field-authors',
	'field-funder-grants',
];

/** `userGroupIds.0`, `options.2.en`, `image.uploadId`: other fields with a list or a file show them as messages of their own. */
function joinErrorsOfLists(errors, fields) {
	const joined = {};
	const names = fields
		.filter(({component}) => componentsWithRows.includes(component))
		.map(({name}) => name);

	Object.entries(errors).forEach(([key, texts]) => {
		const name = names.includes(key.split('.')[0])
			? key
			: key.replace(/\.(\d+(\..*)?|uploadId|altText)$/, '');
		joined[name] = [...new Set([...(joined[name] ?? []), ...texts])];
	});

	return joined;
}

/**
 * The messages for the fields of a form, and those that belong to none of them
 *
 * @param {Object} problem The answer of the API: `{detail, errors: {'title.en': ['…']}}`
 * @param {Array} fields All form fields
 * @return {{errors: Object, others: Array<string>}}
 */
export function sortErrors(problem, fields) {
	const names = new Set(fields.map((field) => field.name));
	const all = Object.entries(joinErrorsOfLists(problem?.errors ?? {}, fields));
	const isOfField = ([key]) => names.has(key.split('.')[0]);

	return {
		errors: structuredErrors(Object.fromEntries(all.filter(isOfField))),
		others: all
			.filter((error) => !isOfField(error))
			.flatMap(([, texts]) => texts),
	};
}
