import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {describe, expect, test} from 'vitest';
import {parsePo} from './po.js';
import {findKeys, readLocale, translations} from './translations.js';

describe('parsePo', () => {
	test('reads messages, also over several lines and with quotes', () => {
		const text = `msgid ""
msgstr ""
"Language: en\\n"

#. a comment
#, fuzzy
msgid "common.save"
msgstr "Save"

msgid "common.confirm"
msgstr ""
"Delete \\"{$name}\\"?\\n"
"This cannot be undone."

msgid "common.untranslated"
msgstr ""

msgid "common.blank"
msgstr " "

#~ msgid "common.obsolete"
#~ msgstr "Obsolete"
`;

		expect(parsePo(text)).toEqual({
			'common.save': 'Save',
			'common.confirm': 'Delete "{$name}"?\nThis cannot be undone.',
		});
	});

	test('takes the first form of a plural', () => {
		expect(
			parsePo(
				'msgid "a"\nmsgid_plural "b"\nmsgstr[0] "one"\nmsgstr[1] "many"\n',
			),
		).toEqual({a: 'one'});
	});
});

test('readLocale leaves out the translation of another English text', () => {
	const root = fs.mkdtempSync(path.join(os.tmpdir(), 'locale-'));
	const write = (name, messages) => {
		fs.mkdirSync(path.join(root, name), {recursive: true});
		fs.writeFileSync(
			path.join(root, name, 'common.po'),
			Object.entries(messages)
				.map(([key, text]) => `msgid "${key}"\nmsgstr "${text}"`)
				.join('\n\n'),
		);
	};
	write('core/en', {about: 'About the journal', save: 'Save', name: 'Name'});
	write('core/de', {about: 'Zur Zeitschrift', save: 'Speichern'});
	write('app/en', {about: 'About the press', name: 'Name'});
	write('app/de', {name: 'Titel'});

	const messages = readLocale(
		[path.join(root, 'core'), path.join(root, 'app')],
		'de',
	);
	fs.rmSync(root, {recursive: true});

	expect(messages).toEqual({save: 'Speichern', name: 'Titel'});
});

test('findKeys finds literal keys only', () => {
	const source = `
		{{ t('common.save') }} t(
			"common.cancel", {a: 1}) tk('common.edit')
		format('not.a.key'); t(variable); t(\`common.\${name}\`)`;

	expect(findKeys(source)).toEqual([
		'common.save',
		'common.cancel',
		'common.edit',
	]);
});

test('a message that is not translated is in English, and keeps its direction', () => {
	const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'translations-'));
	const write = (name, text) => {
		fs.mkdirSync(path.dirname(path.join(directory, name)), {recursive: true});
		fs.writeFileSync(path.join(directory, name), text);
	};
	write('src/a.js', `t('a.done'); t('a.list'); t('a.save');`);
	write(
		'lang/en/a.po',
		'msgid "a.done"\nmsgstr "Done."\n\nmsgid "a.list"\nmsgstr "<p>One.</p><p>Two.</p>"\n\nmsgid "a.save"\nmsgstr "Save"\n',
	);
	write('lang/ar/a.po', 'msgid "a.save"\nmsgstr "حفظ"\n');
	write('lang/fr/a.po', 'msgid "a.save"\nmsgstr "Enregistrer"\n');

	const plugin = translations({
		sources: [`${directory}/src`],
		lang: `${directory}/lang`,
	});
	plugin.buildStart();
	const load = (locale) =>
		JSON.parse(plugin.load(`\0virtual:translations/${locale}`).slice(15, -1));

	expect(load('ar')).toEqual({
		'a.done': '\u2066Done.\u2069',
		'a.list': '<p>\u2066One.\u2069</p><p>\u2066Two.\u2069</p>',
		'a.save': 'حفظ',
	});
	expect(load('fr')).toEqual({
		'a.done': 'Done.',
		'a.list': '<p>One.</p><p>Two.</p>',
		'a.save': 'Enregistrer',
	});
});

// Those of the core, and of each application that is here with it.
const routes = import.meta.glob(
	[
		'../editorial/*outes.js',
		'../../../../../apps/*/resources/js/editorial/*outes.js',
	],
	{query: '?raw', import: 'default', eager: true},
);

test.each(Object.entries(routes))(
	'the titles in %s are marked with tk(), so that they are found',
	(name, source) => {
		expect(source).not.toMatch(/title: (?!tk\(')/);
	},
);

test('a page that is shown needs its messages, others of the library do not', () => {
	const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'translations-'));
	fs.mkdirSync(path.join(directory, 'src'));
	fs.mkdirSync(path.join(directory, 'lang/en'), {recursive: true});
	fs.writeFileSync(path.join(directory, 'src/shown.js'), `t('a.gone')`);
	fs.writeFileSync(path.join(directory, 'src/other.js'), `t('a.other')`);
	const plugin = translations({
		sources: [`${directory}/src`],
		lang: `${directory}/lang`,
	});
	const problems = [];
	const build = (...names) =>
		plugin.buildEnd.call({
			getModuleIds: () => names.map((name) => `${directory}/src/${name}`),
			meta: {watchMode: false},
			error: (message) => problems.push(message),
		});

	plugin.buildStart();
	build();
	expect(problems).toEqual([]);
	build('shown.js', 'shown.js?vue&type=script');
	expect(problems).toHaveLength(1);
	expect(problems[0]).toContain('shown.js: a.gone');
	expect(problems[0]).not.toContain('a.other');
});
