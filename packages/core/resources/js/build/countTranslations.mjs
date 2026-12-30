/**
 * What is left to translate, as a table for docs/shared-core/for-translators.md:
 *
 *   node packages/core/resources/js/build/countTranslations.mjs
 *
 * With a language, e.g. `de`, the messages themselves: those without a translation, and those of a press or a server that
 * speak of journals or articles.
 */
import fs from 'node:fs';
import path from 'node:path';
import {splitPo} from './po.js';
import {messagesOf, shownKeys} from './shownTexts.js';
import {readLocale} from './translations.js';
import {root, saysMore} from './words.js';

const APPS = ['ojs', 'omp', 'ops'];

const shown = APPS.map((app) => {
	const english = readLocale(messagesOf(app), 'en');
	return {
		app,
		english,
		keys: [...shownKeys(app)].filter((key) => key in english).sort(),
	};
});

/** The messages of one application that need somebody who knows this language. */
function lookAt({app, english, keys}, locale) {
	const messages = readLocale(messagesOf(app), locale);
	return {
		missing: keys.filter((key) => !(key in messages)),
		ofJournals:
			app === 'ojs'
				? []
				: keys.filter(
						(key) =>
							key in messages &&
							saysMore(messages[key], english[key], locale),
					),
	};
}

/** Those that wait for a review, in all files of a language. */
function countMarked(locale) {
	return [...new Set(APPS.flatMap(messagesOf))]
		.map((directory) => path.join(directory, locale))
		.filter((directory) => fs.existsSync(directory))
		.flatMap((directory) =>
			fs.readdirSync(directory).map((name) => path.join(directory, name)),
		)
		.flatMap((file) => splitPo(fs.readFileSync(file, 'utf8')))
		.filter(({key, block}) => key && /^#,.*fuzzy/m.test(block)).length;
}

const [chosen] = process.argv.slice(2);

if (chosen) {
	for (const application of shown) {
		const {missing, ofJournals} = lookAt(application, chosen);
		missing.forEach((key) => console.log(application.app, 'missing', key));
		ofJournals.forEach((key) =>
			console.log(application.app, 'journal', key),
		);
	}
} else {
	const names = new Intl.DisplayNames('en', {type: 'language'});
	const locales = fs
		.readdirSync(path.join(root, 'packages/core/lang'))
		.filter((name) => name !== 'en');

	console.log(
		`| | OJS (${shown[0].keys.length}) | OMP (${shown[1].keys.length}) | OPS (${shown[2].keys.length}) | To look at again | Journals in OMP | In OPS |`,
	);
	console.log('|---|--:|--:|--:|--:|--:|--:|');
	for (const locale of locales) {
		const [ojs, omp, ops] = shown.map((application) =>
			lookAt(application, locale),
		);
		const name = names.of(locale.replace('_', '-'));
		console.log(
			`| ${name} \`${locale}\` | ${ojs.missing.length} | ${omp.missing.length} | ${ops.missing.length} | ${countMarked(locale)} | ${omp.ofJournals.length} | ${ops.ofJournals.length} |`,
		);
	}
}
