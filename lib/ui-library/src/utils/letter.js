import {stripHtml} from './html';

/**
 * Letters as the API gives them to those who write an email:
 * `{templates: [{key, name, subject, body}], variables: {locale: {name: value}}}`
 * where the first template is the usual one.
 */

/** Fills in what is known. The other placeholders are filled in when the email is sent. */
export function fillPlaceholders(text, variables = {}) {
	return (text ?? '').replace(/{\$(\w+)}/g, (placeholder, name) =>
		name in variables ? (variables[name] ?? '') : placeholder,
	);
}

/** The languages of the journal in which there is a text, those of the interface and the journal first */
export function getLetterLocales({templates, variables}, preferred = []) {
	const locales = [
		...new Set(templates.flatMap(({body}) => Object.keys(body ?? {}))),
	].filter((locale) => locale in variables);
	const rank = (locale) =>
		preferred.includes(locale) ? preferred.indexOf(locale) : preferred.length;

	return locales.sort((a, b) => rank(a) - rank(b));
}

/**
 * The text of a template in a language, or in another one if it was not translated
 *
 * @return {{subject: string, body: string}}
 */
export function getLetterText({templates, variables}, key, locale) {
	const template = templates.find((template) => template.key === key);
	if (!template) {
		return {subject: '', body: ''};
	}
	const textLocale = template.body?.[locale]
		? locale
		: (Object.keys(template.body ?? {}).find((key) => template.body[key]) ??
			locale);
	const fill = (text) => fillPlaceholders(text, variables[textLocale]);

	return {
		// Is written as plain text, but what fills it is made for the body.
		subject: stripHtml(fill(template.subject?.[textLocale])),
		body: fill(template.body?.[textLocale]),
	};
}

/** Email addresses that somebody has typed into one field */
export function splitAddresses(text) {
	return text.split(/[\s,;]+/).filter(Boolean);
}

/** The errors about `message` in an answer of the API, for the fields of the form: `message.cc.0` is about `cc`. */
export function toLetterFieldErrors(problem) {
	return (
		problem && {
			...problem,
			errors: Object.fromEntries(
				Object.entries(problem.errors ?? {}).map(([key, texts]) => [
					key.replace(/^message\.(\w+).*$/, '$1'),
					texts,
				]),
			),
		}
	);
}
