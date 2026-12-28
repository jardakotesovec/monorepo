/**
 * Nests the flat list of the API: every category gets its `subcategories`
 *
 * @param {Array<{id: number, parentId: number|null}>} categories
 * @return {Array}
 */
export function buildCategoryTree(categories) {
	const nodes = new Map(
		categories.map((category) => [
			category.id,
			{...category, subcategories: []},
		]),
	);
	const roots = [];

	nodes.forEach((node) => {
		// Without this, a category whose parent is missing could not be reached.
		(nodes.get(node.parentId)?.subcategories ?? roots).push(node);
	});

	return roots;
}

/** The ids of a category and of all below it */
export function idsOfBranch({id, subcategories}) {
	return [id, ...subcategories.flatMap(idsOfBranch)];
}

/** How many categories are below this one, at all levels? */
export function countSubcategories(category) {
	return idsOfBranch(category).length - 1;
}
