/**
 * Who stands in the list of the editors: all who would be asked, and whoever has
 * answered, also if they do not work with the submission any more or their
 * account is disabled.
 *
 * @param {Object} authorResponse - Of the round, `{authors: [{id, name}]}`
 * @param {Object|null} response - What the authors answered
 */
export function getAuthorRows({authors}, response) {
	const rows = authors ?? [];
	const {submittedById: id, submittedBy: name} = response ?? {};

	return !id || rows.some((author) => author.id === id)
		? rows
		: [...rows, {id, name}];
}

/**
 * Nobody can be asked. Not if the authors are only hidden from the user, or if
 * the answer of somebody who has left is still being loaded.
 */
export function hasNoAuthors({authors, submittedAt}) {
	return authors?.length === 0 && !submittedAt;
}
