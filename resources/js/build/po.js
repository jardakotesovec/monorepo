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
