import {buildCategoryTree} from '@/managers/CategoryManager/categoryTree.js';

/**
 * Categories as options with the whole way to them, e.g. "Sciences > Biology",
 * and nested for the window where all of them can be seen.
 *
 * @param {Array<{id: number, parentId: number|null, title: Object}>} categories
 * @param {Function} localize
 * @return {{options: Array<{value: number, label: string}>, items: Array}}
 */
export function toCategoryOptions(categories, localize) {
	const options = [];

	function describe({id, title, subcategories}, parents) {
		const name = localize(title);
		const path = [...parents, name];
		const option = {value: id, label: path.join(' > ')};
		options.push(option);
		return {
			...option,
			name,
			selectable: true,
			items: subcategories.map((category) => describe(category, path)),
		};
	}

	const items = buildCategoryTree(categories).map((category) =>
		describe(category, []),
	);

	return {options, items};
}
