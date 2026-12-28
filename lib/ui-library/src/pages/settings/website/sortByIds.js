/** The items in the order of the ids; those that are not named come last, as they were. */
export function sortByIds(items, ids) {
	const positionOf = ({id}) =>
		ids.includes(id) ? ids.indexOf(id) : ids.length;

	return [...items].sort((a, b) => positionOf(a) - positionOf(b));
}
