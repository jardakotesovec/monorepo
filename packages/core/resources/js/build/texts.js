import path from 'node:path';
import {keysOfPhp, keysOfScripts, messagesOf, shownKeys} from './shownTexts.js';
import {readLocale} from './translations.js';
import {root} from './words.js';

/** What only other applications call things, in the languages that are complete enough to look at. "Journal" is mostly a log in French. */
const WORDS_OF_OTHERS = {
	ojs: {
		en: /\b(?:monographs?|preprints?)\b/i,
		fr: /\b(?:monographies?|prépublications?)\b/i,
	},
	omp: {
		en: /\b(?:journals?|articles?|preprints?)\b/i,
		fr: /\b(?:(?:un|ce|votre) journal|revues?|articles?|prépublications?)\b/i,
	},
	ops: {
		en: /\b(?:journals?|articles?|monographs?|press(?:es)?(?! "|'))\b/i,
		fr: /\b(?:(?:un|ce|votre) journal|revues?|articles?|monographies?)\b/i,
	},
};

const LANGUAGES = {en: 'en', fr: 'fr', fr_CA: 'fr'};

/** They speak of journals and articles in every application. */
const RIGHT_EVERYWHERE = [
	// Works in the references: most of them are articles.
	/^submission\.citations\.structured\./,
	/^metadata\.property\./,
	/^review\.anonymousPeerReview$/,
	// It names all three applications.
	/^orcid\.manager\.siteWide\.description$/,
	// Options of the theme that an application has or has not.
	/^plugins\.themes\.default\.option\..*(?:JournalIndex|PressIndex|CatalogSeriesListing|\.ojs$|\.omp$|\.ops$)/,
];

/** They have no text of ours, or are in a view that the plugin does not show in this application. */
const NOT_MISSING = [
	// Messages of Laravel
	/^validation\./,
	// What Crossref adds to the page of an article
	/^plugins\.generic\.crossref\.(?:citedBy|settings\.crossmark)/,
];

/** What is wrong with the texts of an application: messages without an English text, and those with words of another application. */
export const mistakesIn = (app) => [...missing(app), ...wrongWords(app)];

const matches = (key, patterns) =>
	patterns.some((pattern) => pattern.test(key));

function missing(app) {
	const english = readLocale(messagesOf(app), 'en');
	return [...keysOfScripts(app), ...keysOfPhp(app)]
		.filter(([key]) => !(key in english) && !matches(key, NOT_MISSING))
		.map(
			([key, file]) =>
				`${key} has no English text, used in ${path.relative(root, file)}`,
		);
}

function wrongWords(app) {
	const keys = [...shownKeys(app)].filter(
		(key) => !matches(key, RIGHT_EVERYWHERE),
	);
	return Object.entries(LANGUAGES).flatMap(([locale, language]) => {
		const messages = readLocale(messagesOf(app), locale);
		return keys
			.filter((key) => key in messages)
			.map((key) => ({
				key,
				// Not the names of variables, nor what is inside of tags
				words: messages[key]
					.replace(/\{\$\w+\}|<[^>]*>/g, ' ')
					.match(WORDS_OF_OTHERS[app][language]),
			}))
			.filter(({words}) => words)
			.map(({key, words}) => `${key} says "${words[0]}" in ${locale}`);
	});
}
