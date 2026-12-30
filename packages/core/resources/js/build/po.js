/** Reads the messages of a .po file: `{'common.save': 'Save'}`. Those without a text are left out. */
export function parsePo(text) {
	const messages = {};
	let key = null;
	let value = '';
	let target = null;

	function finish() {
		if (key && value.trim()) {
			messages[key] = value;
		}
		key = null;
		value = '';
		target = null;
	}

	for (const line of text.split(/\r?\n/)) {
		const [, keyword, quoted] =
			line.match(/^(?:(\w+(?:\[\d+\])?)\s+)?"(.*)"\s*$/) ?? [];

		if (quoted === undefined) {
			continue;
		}

		const content = JSON.parse(`"${quoted.replaceAll('\t', '\\t')}"`);

		if (keyword === 'msgid') {
			finish();
			key = content;
			target = 'key';
		} else if (keyword === 'msgstr' || keyword === 'msgstr[0]') {
			value = content;
			target = 'value';
		} else if (keyword) {
			// Plural forms are not used in the interface.
			target = null;
		} else if (target === 'key') {
			key += content;
		} else if (target === 'value') {
			value += content;
		}
	}

	finish();

	return messages;
}

const BLOCKS = /\n[ \t]*\n/;
const KEY = /^msgid (?<lines>"[^\n]*(?:\n"[^\n]*)*)/m;

/** The parts of a .po file as they are written there, with their comments and marks. The first has no key. */
export function splitPo(text) {
	return text
		.trim()
		.split(BLOCKS)
		.map((block) => ({
			key: block
				.match(KEY)
				?.groups.lines.split('\n')
				.map((line) => line.trim().slice(1, -1))
				.join(''),
			block,
		}));
}

export const joinPo = (parts) =>
	`${parts.map(({block}) => block).join('\n\n')}\n`;

/**
 * The same parts with another one, of the message `key`: in place of one without a text, or behind the message that comes
 * before it in the English file.
 */
export function addToPo(parts, key, block, englishKeys) {
	const existing = parts.findIndex((part) => part.key === key);
	if (existing >= 0) {
		return parts.with(existing, {key, block});
	}
	const before = new Set(englishKeys.slice(0, englishKeys.indexOf(key)));
	const place = parts.findLastIndex((part) => before.has(part.key));
	return parts.toSpliced(
		(place < 0 ? parts.findLastIndex((part) => !part.key) : place) + 1,
		0,
		{key, block},
	);
}
