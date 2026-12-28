import {beforeEach, describe, expect, test} from 'vitest';
import {ref} from 'vue';
import {useNavigationMenuEditor} from './useNavigationMenuEditor';

describe('moves without dragging', () => {
	let editor;
	const names = (id, panel = 'assigned') =>
		editor.getMoves(id, panel).map(({name}) => name);
	const move = (id, name, panel = 'assigned') =>
		editor.handleMove(
			editor.getMoves(id, panel).find((move) => move.name === name).payload,
		);
	const ids = (items) =>
		items.map(({id, children}) =>
			children?.length ? [id, ids(children)] : id,
		);

	beforeEach(() => {
		const item = (id, children = []) => ({id, title: `${id}`, children});
		editor = useNavigationMenuEditor({
			assignedItems: ref([item(1), item(2, [item(3), item(4)]), item(5)]),
			unassignedItems: ref([item(6)]),
		});
	});

	test('only those that are possible are offered', () => {
		expect(names(6, 'unassigned')).toEqual(['add']);
		expect(names(1)).toEqual(['down', 'remove']);
		// It has a submenu, which would be on the third level.
		expect(names(2)).toEqual(['up', 'down', 'remove']);
		expect(names(3)).toEqual(['down', 'outOfSubmenu', 'remove']);
		expect(names(4)).toEqual(['up', 'outOfSubmenu', 'remove']);
		expect(names(5)).toEqual(['up', 'intoSubmenu', 'remove']);
	});

	test('up and down stay on the level', () => {
		move(5, 'up');
		move(3, 'down');
		expect(ids(editor.assignedItems.value)).toEqual([1, 5, [2, [4, 3]]]);
	});

	test('into the submenu of the item above and out again', () => {
		move(5, 'intoSubmenu');
		expect(ids(editor.assignedItems.value)).toEqual([1, [2, [3, 4, 5]]]);
		move(3, 'outOfSubmenu');
		expect(ids(editor.assignedItems.value)).toEqual([1, [2, [4, 5]], 3]);
	});

	test('to the menu and away from it', () => {
		move(6, 'add', 'unassigned');
		move(1, 'remove');
		expect(ids(editor.assignedItems.value)).toEqual([[2, [3, 4]], 5, 6]);
		expect(ids(editor.unassignedItems.value)).toEqual([1]);
	});
});
