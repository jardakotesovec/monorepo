import fs from 'node:fs';
import path from 'node:path';
import {parsePo} from './po.js';

const MODULE = 'virtual:translations';
// t('common.save') and tk('common.save'), also across lines
const KEYS = /(?:^|\W)tk?\(\s*(['"`])(?<key>[^'"`$]+)\1/g;

/** The keys of all messages that a source text uses. */
export function findKeys(source) {
	return [...source.matchAll(KEYS)].map((match) => match.groups.key);
}

/** The keys that the scripts of these directories use. */
export function findKeysIn(directories) {
	const files = directories.flatMap((directory) =>
		filesIn(
			directory,
			(name) =>
				/\.(vue|js)$/.test(name) && !/\.(stories|test|mocks)\.js$/.test(name),
		),
	);
	return new Set(
		files.flatMap((name) => findKeys(fs.readFileSync(name, 'utf8'))),
	);
}

/** All messages of a directory with .po files. Those of locale.po win, as in PoLoader.php. */
export function readMessages(directory) {
	const isLast = (name) => path.basename(name) === 'locale.po';
	return Object.assign(
		{},
		...filesIn(directory, (name) => name.endsWith('.po'))
			.sort((a, b) => isLast(a) - isLast(b))
			.map((name) => parsePo(fs.readFileSync(name, 'utf8'))),
	);
}

function filesIn(directory, isWanted) {
	return fs
		.readdirSync(directory, {recursive: true})
		.map((name) => path.join(directory, name))
		.filter((name) => isWanted(name) && fs.statSync(name).isFile())
		.sort();
}

const BLOCK =
	/<(?:p|div|li|ul|ol|h\d)\b[^>]*>|<\/(?:p|div|li|ul|ol|h\d)>|<br\b[^>]*>/g;

/**
 * A text from left to right for a page from right to left: marked with characters
 * nobody sees, so that a full stop at its end stays there. They count up to the end
 * of a paragraph.
 */
const isolate = (text) =>
	`\u2066${text.replace(BLOCK, '\u2069$&\u2066')}\u2069`.replaceAll(
		'\u2066\u2069',
		'',
	);

function isRightToLeft(code) {
	const locale = new Intl.Locale(code.replace(/[_@]/g, '-'));
	return (locale.getTextInfo?.() ?? locale.textInfo).direction === 'rtl';
}

/**
 * Puts the messages of the interface into one file per language, built from the
 * .po files in lang/. The browser loads only the language in use:
 *
 *   import translations from 'virtual:translations';
 *   const messages = (await translations.fr_CA()).default;
 *
 * Messages that are not translated are in English.
 */
export function translations({sources, lang, fallback = 'en'}) {
	let messages = {};

	return {
		name: 'translations',

		buildStart() {
			const keys = findKeysIn(sources);
			const all = readMessages(path.join(lang, fallback));
			const missing = [...keys].filter((key) => !(key in all)).sort();

			if (missing.length) {
				this.warn(`No message in lang/${fallback}: ${missing.join(', ')}`);
			}

			messages = {};

			for (const locale of fs.readdirSync(lang)) {
				if (!fs.statSync(path.join(lang, locale)).isDirectory()) {
					continue;
				}

				const own =
					locale === fallback ? all : readMessages(path.join(lang, locale));
				const toFallback = isRightToLeft(locale) ? isolate : (text) => text;
				messages[locale] = Object.fromEntries(
					[...keys]
						.filter((key) => key in all || key in own)
						.sort()
						.map((key) => [key, own[key] ?? toFallback(all[key])]),
				);
			}
		},

		resolveId(id) {
			return id === MODULE || id.startsWith(`${MODULE}/`) ? `\0${id}` : null;
		},

		load(id) {
			if (id === `\0${MODULE}`) {
				const entries = Object.keys(messages).map(
					(locale) =>
						`${JSON.stringify(locale)}: () => import('${MODULE}/${locale}')`,
				);
				return `export default {${entries.join(',')}};`;
			}

			if (id.startsWith(`\0${MODULE}/`)) {
				const locale = id.slice(MODULE.length + 2);
				return `export default ${JSON.stringify(messages[locale])};`;
			}

			return null;
		},
	};
}
