import path from 'node:path';
import {readMessages} from './translations.js';

export const root = path.resolve(import.meta.dirname, '../../../../..');

/** Where an application is in this repository. */
export const directoryOf = (app) => path.join(root, 'apps', app);

const words = new Map();

/** What a language calls a journal and an article: a pattern that finds them with other endings, or null if nobody has translated them. */
function wordsOfJournals(locale) {
	if (!words.has(locale)) {
		const messages = readMessages(
			path.join(directoryOf('ojs'), 'lang', locale),
		);
		const starts = [
			['context.context', 'context.contexts'],
			['article.article', 'article.articles'],
		]
			.map((keys) => keys.map((key) => messages[key]).filter(Boolean))
			.filter((forms) => forms.length)
			.map(sharedStart)
			// Some scripts have no space between words.
			.map((start) =>
				/^[\p{Script=Latin}\p{Script=Cyrillic}\p{Script=Greek}]/u.test(start)
					? `(?<!\\p{L})${start}\\p{L}{0,4}(?!\\p{L})`
					: start,
			);
		words.set(
			locale,
			starts.length ? new RegExp(starts.join('|'), 'iu') : null,
		);
	}
	return words.get(locale);
}

/** "článek" and "články" begin with "člán". */
function sharedStart([one, many = one]) {
	const length = [...one].findIndex((letter, index) => letter !== many[index]);
	return length < 3 ? one : one.slice(0, length);
}

export const speaksOfJournals = (translation, locale) =>
	wordsOfJournals(locale)?.test(translation.replace(/\{\$\w+\}/g, '')) ?? false;

/** Whether a translation speaks of journals or articles and the English text does not. Some languages call a log a journal. */
export const saysMore = (translation, english, locale) =>
	!/journal|article|\blog/i.test(english) &&
	speaksOfJournals(translation, locale);
