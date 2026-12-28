import {describe, expect, test} from 'vitest';
import {getAreaOptions, toEditorItems, toMenuEntries} from './menuItems';

const items = [
	{id: 1, name: 'About', condition: null},
	{id: 2, name: 'Contact', condition: 'Only with a contact'},
	{id: 3, name: 'Search', condition: null},
];
const menu = {
	area: 'primary',
	items: [{itemId: 1, children: [{itemId: 2}]}],
};

describe('items of a menu', () => {
	test('are a tree in the editor, and what is not in it is offered', () => {
		const {assignedItems, unassignedItems} = toEditorItems(menu, items);

		expect(assignedItems).toEqual([
			{
				id: 1,
				title: 'About',
				conditionalWarning: null,
				children: [
					{
						id: 2,
						title: 'Contact',
						conditionalWarning: 'Only with a contact',
						children: [],
					},
				],
			},
		]);
		expect(unassignedItems.map(({id}) => id)).toEqual([3]);
	});

	test('go back to the API as they came', () => {
		const {assignedItems} = toEditorItems(menu, items);

		expect(toMenuEntries(assignedItems)).toEqual(menu.items);
	});

	test('a new menu is empty', () => {
		const {assignedItems, unassignedItems} = toEditorItems(undefined, items);

		expect(assignedItems).toEqual([]);
		expect(unassignedItems).toHaveLength(3);
	});
});

test('areas are those of the theme and the present one', () => {
	const areas = {primary: 'Main menu', policy: 'Policies'};
	const main = {value: 'primary', label: 'Main menu'};
	const policy = {value: 'policy', label: 'Policies'};

	expect(getAreaOptions(areas)).toEqual([main, policy]);
	expect(getAreaOptions(areas, 'primary')).toEqual([main, policy]);
	expect(getAreaOptions(areas, 'footer')).toEqual([
		{value: 'footer', label: 'footer'},
		main,
		policy,
	]);
});
