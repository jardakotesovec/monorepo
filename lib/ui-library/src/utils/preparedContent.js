/**
 * Placeholders that can be inserted into a text, for `preparedContent` of FieldPreparedContent
 *
 * @param {Array<{name: String, description: String}>} variables - From the API
 */
export function toPreparedContent(variables) {
	return variables.map(({name, description}) => ({
		key: name,
		description,
		value: `{$${name}}`,
	}));
}

/** Puts the values in the place of `{$key}`. */
export function renderPreparedContent(text, preparedContent) {
	return preparedContent.reduce(
		(rendered, {key, value}) =>
			rendered.replaceAll(`{$${key}}`, () => value ?? ''),
		text,
	);
}
