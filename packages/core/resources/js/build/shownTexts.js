import fs from 'node:fs';
import path from 'node:path';
import {findKeys, readLocale} from './translations.js';
import {directoryOf, root} from './words.js';

const IMPORTS =
	/(?:\bfrom|\bimport)\s*\(?\s*(['"])(?<name>(?:[.@]|~core)[^'"]*)\1/g;
const PHP_KEYS =
	/\b(?:__|trans_choice)\(\s*(['"])(?<key>[a-zA-Z]\w*(?:\.[\w-]+)+)\1\s*[,)]/g;
const STRINGS = /(['"])(?<text>[A-Za-z]\w*(?:\.[\w-]+)+\.?)(?:\1|\{?\$)/g;

/** The packages that only some applications have. */
const PACKAGES = {
	ojs: ['galleys', 'review-export', 'eidos'],
	omp: ['review-export'],
	ops: ['galleys'],
};

/** Where an application and its plugins have their .po files, in the order in which they are read. */
export const messagesOf = (app) =>
	[
		path.join(root, 'packages/core/lang'),
		path.join(directoryOf(app), 'lang'),
		...packagesOf(app).map((name) => path.join(name, 'lang')),
		...[
			...pluginsIn(path.join(root, 'packages/plugins'), app),
			...pluginsIn(path.join(directoryOf(app), 'plugins'), app),
		].flatMap((plugin) => [
			path.join(plugin, 'lang'),
			path.join(plugin, `lang-${app}`),
		]),
	].filter((directory) => fs.existsSync(directory));

/** The keys of the messages that an application shows: those of the scripts behind its main.js, of its PHP code and views, and the names of plugins. */
export function shownKeys(app) {
	const all = Object.keys(readLocale(messagesOf(app), 'en'));
	const inPhp = new Set(
		phpFiles(app).flatMap((file) =>
			[...read(file).matchAll(STRINGS)].map((match) => match.groups.text),
		),
	);
	// 'submission.dashboard.view.'.$name
	const starts = [...inPhp].filter((text) => /\..+\.$/.test(text));

	return new Set([
		...keysOfScripts(app).keys(),
		...all.filter(
			(key) => inPhp.has(key) || starts.some((start) => key.startsWith(start)),
		),
	]);
}

/** @returns {Map<String, String>} the keys that its scripts use, each with a file that does */
export function keysOfScripts(app) {
	const keys = new Map();
	const files = [path.join(directoryOf(app), 'resources/js/editorial/main.js')];
	const seen = new Set(files);

	for (const file of files) {
		const source = read(file);
		findKeys(source).forEach((key) => keys.set(key, file));

		for (const {groups} of source.matchAll(IMPORTS)) {
			const found = resolve(groups.name, file);
			if (found && !seen.has(found)) {
				seen.add(found);
				files.push(found);
			}
		}
	}

	return keys;
}

/** @returns {Map<String, String>} the keys that PHP code and views translate, each with a file that does */
export const keysOfPhp = (app) =>
	new Map(
		phpFiles(app).flatMap((file) =>
			[...read(file).matchAll(PHP_KEYS)].map(({groups}) => [groups.key, file]),
		),
	);

function resolve(name, from) {
	const base = name
		.replace(/^@\//, `${root}/lib/ui-library/src/`)
		.replace(/^~core\//, `${root}/packages/core/resources/js/`);
	const file = path.resolve(path.dirname(from), base.split('?')[0]);
	return ['', '.js', '.vue', '/index.js']
		.map((ending) => file + ending)
		.find((found) => /\.(js|vue)$/.test(found) && fs.existsSync(found));
}

function phpFiles(app) {
	const others = Object.keys(PACKAGES).filter((name) => name !== app);
	const isOfOther = new RegExp(
		`/(?:views-|src/)(?:${others.join('|')})/|/(?:tests|vendor|node_modules)/`,
		'i',
	);
	return [
		...['app', 'database', 'resources/views', 'routes', 'plugins'].map((name) =>
			path.join(directoryOf(app), name),
		),
		path.join(root, 'packages/core'),
		...packagesOf(app),
		...pluginsIn(path.join(root, 'packages/plugins'), app),
	]
		.filter((directory) => fs.existsSync(directory))
		.flatMap((directory) =>
			fs
				.readdirSync(directory, {recursive: true})
				.filter((name) => /\.php$|(?:^|\/)plugin\.json$/.test(name))
				.map((name) => path.join(directory, name)),
		)
		.filter((name) => !isOfOther.test(name.slice(root.length)));
}

const packagesOf = (app) =>
	['default-theme', ...PACKAGES[app]].map((name) =>
		path.join(root, 'packages', name),
	);

/** The plugins of a directory that this application can have. */
function pluginsIn(directory, app) {
	return (fs.existsSync(directory) ? fs.readdirSync(directory) : [])
		.map((name) => path.join(directory, name, 'plugin.json'))
		.filter((manifest) => fs.existsSync(manifest))
		.filter((manifest) => JSON.parse(read(manifest)).apps?.includes(app))
		.map((manifest) => path.dirname(manifest))
		.sort();
}

const read = (file) => fs.readFileSync(file, 'utf8');
