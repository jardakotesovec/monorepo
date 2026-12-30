import {expect, test} from 'vitest';
import {addToPo, joinPo, splitPo} from './po.js';

const file = `msgid ""
msgstr ""
"Language: de\\n"

# Somebody's comment
#, fuzzy
msgid "common.save"
msgstr "Speichern"

msgid ""
"common."
"cancel"
msgstr ""

#~ msgid "common.old"
#~ msgstr "Alt"
`;

test('a file is the same after it was split and joined', () => {
	const parts = splitPo(file);

	expect(joinPo(parts)).toBe(file);
	expect(parts.map(({key}) => key)).toEqual([
		'',
		'common.save',
		'common.cancel',
		undefined,
	]);
});

test('a message goes where the English file has it', () => {
	const english = ['', 'common.add', 'common.save', 'common.edit'];
	const add = (key) =>
		addToPo(splitPo(file), key, `msgid "${key}"`, english).map(
			(part) => part.key,
		);

	expect(add('common.edit').slice(0, 3)).toEqual([
		'',
		'common.save',
		'common.edit',
	]);
	expect(add('common.add').slice(0, 3)).toEqual([
		'',
		'common.add',
		'common.save',
	]);
});

test('a message takes the place of one without a text', () => {
	const block = 'msgid "common.cancel"\nmsgstr "Abbrechen"';
	const parts = addToPo(splitPo(file), 'common.cancel', block, []);

	expect(parts).toHaveLength(4);
	expect(parts[2].block).toBe(block);
});
