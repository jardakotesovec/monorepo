/**
 * Takes over the translations of version 3 that are missing here:
 *
 *   node packages/core/resources/js/build/takeTranslations.mjs {directory with the code of 3.x in ojs, omp and ops}
 *
 * A translation belongs to an English text. It is taken where ours is still the same as that of 3.x: from the message with
 * the same key, or from others with this text if all of them have the same translation. A single word can mean several
 * things, so two of them have to agree on it. One that waits for a review ("fuzzy") is only taken for the same key, and
 * keeps the mark. A press or a server gets none that speaks of journals. What is there already stays as it is.
 */
import fs from 'node:fs';
import path from 'node:path';
import {addToPo, joinPo, parsePo, splitPo} from './po.js';
import {root, saysMore} from './words.js';

const APPS = ['ojs', 'omp', 'ops'];

const [old] = process.argv.slice(2);
if (!APPS.every((app) => fs.existsSync(path.join(old ?? '', app, 'locale')))) {
	console.error(
		'Usage: takeTranslations.mjs {directory of ojs, omp and ops}',
	);
	process.exit(1);
}

const filesOf = (directory) =>
	fs.existsSync(directory)
		? fs.readdirSync(directory).filter((name) => name.endsWith('.po'))
		: [];

const remembered = new Map();

/** All messages of one language in a directory: what they say, and how they are written in their file. */
function read(directory, locale) {
	const name = path.join(directory, locale);
	if (!remembered.has(name)) {
		const messages = new Map();
		for (const file of filesOf(name)) {
			const text = fs.readFileSync(path.join(name, file), 'utf8');
			const parsed = parsePo(text);
			for (const {key, block} of splitPo(text)) {
				if (key in parsed) {
					messages.set(key, {text: parsed[key], block, file});
				}
			}
		}
		remembered.set(name, messages);
	}
	return remembered.get(name);
}

/** Directories that have English messages, also those of plugins. */
const directoriesIn = (base, pattern) =>
	fs
		.globSync(pattern, {cwd: base})
		.map((name) => path.join(base, name))
		.filter((name) => filesOf(path.join(name, 'en')).length)
		.sort();

const sources = APPS.flatMap((app) =>
	directoriesIn(
		path.join(old, app),
		'{locale,lib/pkp/locale,{,lib/pkp/}plugins/*/*/locale}',
	).map((directory) => ({app, directory})),
);

const withoutBreaks = (text) => text.replace(/\s+/g, ' ').trim();

/** The messages of 3.x by their English text. */
const byText = Map.groupBy(
	sources.flatMap((source) =>
		[...read(source.directory, 'en')].map(([name, {text}]) => ({
			name,
			source,
			text: withoutBreaks(text),
		})),
	),
	({text}) => text,
);

/** What is of one application says so in its path. The rest is shared. */
function applicationOf(directory) {
	const name = path.relative(root, directory);
	return name.match(/(?:^apps\/|\/lang-)(ojs|omp|ops)/)?.[1] ?? null;
}

/** The translation of 3.x for an English text, or null. */
function find(key, english, locale, app) {
	const fits = (text) =>
		(text.match(/\{\$\w+\}/g) ?? []).every((name) =>
			english.includes(name),
		) &&
		(app === 'ojs' || !saysMore(text, english, locale));

	const found = (byText.get(withoutBreaks(english)) ?? [])
		.map(({name, source}) => ({
			name,
			source,
			...read(source.directory, locale).get(name),
		}))
		.filter(
			({name, text, block}) =>
				text &&
				fits(text) &&
				(name === key || !/^#,.*fuzzy/m.test(block)),
		);
	const named = found.filter(({name}) => name === key);

	if (named.length) {
		return named.find(({source}) => source.app === app) ?? named[0];
	}

	const agree = new Set(found.map(({text}) => text.trim())).size === 1;
	const isClear =
		english.trim().includes(' ') ||
		new Set(found.map(({name}) => name)).size > 1;
	return agree && isClear ? found[0] : null;
}

const header = (locale) => `msgid ""
msgstr ""
"Language: ${locale}\\n"
"MIME-Version: 1.0\\n"
"Content-Type: text/plain; charset=UTF-8\\n"
"Content-Transfer-Encoding: 8bit\\n"`;

function write(directory, locale, file, key, block) {
	const target = path.join(directory, locale, file);
	const parts = fs.existsSync(target)
		? splitPo(fs.readFileSync(target, 'utf8'))
		: [{block: header(locale)}];
	const inEnglish = splitPo(
		fs.readFileSync(path.join(directory, 'en', file), 'utf8'),
	).map((part) => part.key);
	const named = block.replace(/^msgid .*(?:\n".*)*/m, () => `msgid "${key}"`);

	fs.mkdirSync(path.dirname(target), {recursive: true});
	fs.writeFileSync(target, joinPo(addToPo(parts, key, named, inEnglish)));
}

const locales = fs
	.readdirSync(path.join(root, 'packages/core/lang'))
	.filter((name) => name !== 'en');
const counts = {};

for (const directory of directoriesIn(
	root,
	'{{apps/*,packages/*}/lang,{packages/,apps/*/}plugins/*/lang*}',
)) {
	const name = path.relative(root, directory);
	const app = applicationOf(directory);

	for (const locale of locales) {
		for (const [key, {text, file}] of read(directory, 'en')) {
			const translation =
				!read(directory, locale).has(key) &&
				find(key, text, locale, app);
			if (translation) {
				write(directory, locale, file, key, translation.block);
				counts[name] = (counts[name] ?? 0) + 1;
			}
		}
	}
}

console.table(counts);
