import {expect, test} from 'vitest';
import {sortByIds} from './sortByIds';

test('puts items in the order of the ids and new ones last', () => {
	const items = [{id: 1}, {id: 2}, {id: 3}, {id: 4}];

	expect(sortByIds(items, [4, 9, 2]).map(({id}) => id)).toEqual([4, 2, 1, 3]);
	expect(sortByIds(items, [])).toEqual(items);
});
