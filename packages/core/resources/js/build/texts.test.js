import fs from 'node:fs';
import path from 'node:path';
import {expect, test} from 'vitest';
import {messagesOf} from './shownTexts.js';
import {mistakesIn} from './texts.js';
import {root, saysMore} from './words.js';

test.each(['ojs', 'omp', 'ops'])(
	'%s has an English text for every message, and no words of another application in English and French',
	(app) => {
		expect(mistakesIn(app)).toEqual([]);
	},
	20_000,
);

test('a message is only once in a file, also among those that are crossed out: gettext refuses it, and the last one hides the others', () => {
	const twice = ['ojs', 'omp', 'ops']
		.flatMap(messagesOf)
		.flatMap((directory) => fs.globSync(`${directory}/*/*.po`))
		.flatMap((file) => {
			const keys = [
				...fs.readFileSync(file, 'utf8').matchAll(/^(?:#~ )?msgid "(.+)"$/gm),
			].map((match) => match[1]);
			return keys
				.filter((key, index) => keys.indexOf(key) !== index)
				.map((key) => `${key} in ${path.relative(root, file)}`);
		});

	expect([...new Set(twice)]).toEqual([]);
}, 20_000);

test('a translation can speak of journals where the English text does not', () => {
	expect(saysMore('Obsah časopisu', 'Contents', 'cs')).toBe(true);
	expect(saysMore('Obsah časopisů', 'Contents of journals', 'cs')).toBe(false);
	expect(saysMore('Obsah', 'Contents', 'cs')).toBe(false);
});

test('names of variables are no words', () => {
	expect(saysMore('{$article} geöffnet', 'Opened', 'de')).toBe(false);
});
