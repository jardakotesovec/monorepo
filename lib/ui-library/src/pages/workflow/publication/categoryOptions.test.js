import {describe, expect, test} from 'vitest';
import {toCategoryOptions} from './categoryOptions';

describe('toCategoryOptions', () => {
	test('names the way to a category and nests them', () => {
		const {options, items} = toCategoryOptions(
			[
				{id: 2, parentId: 1, title: {en: 'Biology'}},
				{id: 1, parentId: null, title: {en: 'Sciences'}},
				{id: 3, parentId: 2, title: {en: 'Birds'}},
			],
			({en}) => en,
		);

		expect(options).toEqual([
			{value: 1, label: 'Sciences'},
			{value: 2, label: 'Sciences > Biology'},
			{value: 3, label: 'Sciences > Biology > Birds'},
		]);
		// The window shows the name below its parent, the field the whole way.
		expect(items[0].items[0].items[0]).toEqual({
			value: 3,
			label: 'Sciences > Biology > Birds',
			name: 'Birds',
			selectable: true,
			items: [],
		});
	});
});
