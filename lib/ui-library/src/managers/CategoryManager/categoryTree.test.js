import {describe, expect, test} from 'vitest';
import {
	buildCategoryTree,
	countSubcategories,
	idsOfBranch,
} from './categoryTree';

describe('categoryTree', () => {
	const tree = buildCategoryTree([
		{id: 3, parentId: 2},
		{id: 1, parentId: null},
		{id: 2, parentId: 1},
		{id: 4, parentId: 1},
		{id: 9, parentId: 77},
	]);

	test('nests categories in the order of the list, also below a later one', () => {
		expect(tree.map(({id}) => id)).toEqual([1, 9]);
		expect(tree[0].subcategories.map(({id}) => id)).toEqual([2, 4]);
		expect(tree[0].subcategories[0].subcategories[0].id).toBe(3);
	});

	test('knows what is in a branch', () => {
		expect(idsOfBranch(tree[0])).toEqual([1, 2, 3, 4]);
	});

	test('counts all levels', () => {
		expect(countSubcategories(tree[0])).toBe(3);
		expect(countSubcategories(tree[1])).toBe(0);
	});
});
