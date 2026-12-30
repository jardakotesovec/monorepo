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

/**
 * All messages of directories with .po files. Those of locale.po win, and those of
 * later directories, as in PoLoader.php.
 */
export function readMessages(...directories) {
	const isLast = (name) => path.basename(name) === 'locale.po';
	return Object.assign(
		{},
		...directories
			.filter((directory) => fs.existsSync(directory))
			.flatMap((directory) =>
				filesIn(directory, (name) => name.endsWith('.po')).sort(
					(a, b) => isLast(a) - isLast(b),
				),
			)
			.map((name) => parsePo(fs.readFileSync(name, 'utf8'))),
	);
}

/**
 * The messages of one language. Where a later directory has another English text, a translation from an earlier
 * one says something else and is left out, as in PoLoader.php.
 */
export function readLocale(directories, locale) {
	const english = {};
	const messages = {};

	for (const directory of directories) {
		for (const [key, text] of Object.entries(
			readMessages(path.join(directory, 'en')),
		)) {
			if (english[key] !== text) {
				delete messages[key];
			}
			english[key] = text;
		}
		Object.assign(messages, readMessages(path.join(directory, locale)));
	}

	return messages;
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
 * .po files in these directories, of which later ones win. The browser loads only the language in use:
 *
 *   import translations from 'virtual:translations';
 *   const messages = (await translations.fr_CA()).default;
 *
 * Messages that are not translated are in English, also where only an earlier directory
 * has a translation, of another English text.
 */
export function translations({sources, lang, fallback = 'en'}) {
	const directories = [lang].flat();
	const read = (locale) => readLocale(directories, locale);
	const locales = () =>
		new Set(
			directories.flatMap((directory) =>
				fs
					.readdirSync(directory)
					.filter((name) =>
						fs.statSync(path.join(directory, name)).isDirectory(),
					),
			),
		);
	let messages = {};

	return {
		name: 'translations',

		buildStart() {
			const keys = findKeysIn(sources);
			const all = read(fallback);
			messages = {};

			for (const locale of [...locales()].sort()) {
				const own = locale === fallback ? all : read(locale);
				const toFallback = isRightToLeft(locale) ? isolate : (text) => text;
				messages[locale] = Object.fromEntries(
					[...keys]
						.filter((key) => key in all || key in own)
						.sort()
						.map((key) => [key, own[key] ?? toFallback(all[key])]),
				);
			}
		},

		/**
		 * Only by now it is known which modules are in it: an application does not show all pages of
		 * the library. Of those that it has, nobody should read the key of a message.
		 */
		buildEnd(error) {
			if (error) {
				return;
			}
			const files = [...this.getModuleIds()]
				.map((id) => id.split('?')[0])
				.filter((name) =>
					sources.some((directory) => name.startsWith(directory + path.sep)),
				);
			const missing = [...new Set(files)].sort().flatMap((name) => {
				const keys = findKeys(fs.readFileSync(name, 'utf8')).filter(
					(key) => !(key in messages[fallback]),
				);
				return keys.length ? [`${name}: ${keys.join(', ')}`] : [];
			});

			if (missing.length) {
				this[this.meta.watchMode ? 'warn' : 'error'](
					`No message in ${fallback} for\n${missing.join('\n')}`,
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
