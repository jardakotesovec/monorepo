/** The option for a term. The API has terms without an identifier as text only. */
export function toItem(term) {
	const value = typeof term === 'string' ? {name: term} : term;
	const {name, label, identifier, ...extraItems} = value;

	return {value, label: label ?? name, identifier, extraItems};
}

/**
 * The options for a text. What was found before is narrowed down until there is an
 * answer. The text itself is offered already, but not with the identifier that a
 * vocabulary has for it.
 */
export function findTerms(terms, text) {
	const wanted = text.toLowerCase();

	return terms
		.map(toItem)
		.filter(
			({label, identifier}) =>
				(identifier || label !== text) &&
				[label, identifier].some((part) =>
					part?.toLowerCase().includes(wanted),
				),
		);
}
