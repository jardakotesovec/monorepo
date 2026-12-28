import {expect, test} from 'vitest';
import {groupItems, isFinished} from './toolRunStatuses.js';

test('items stand under their kind', () => {
	expect(
		groupItems({
			counts: {Articles: 3, Issues: 1},
			items: [
				{kind: 'Articles', title: 'A', id: 1},
				{kind: 'Issues', title: 'Vol. 1', id: 1},
				{kind: 'Articles', title: 'B', id: 2},
			],
		}),
	).toEqual([
		{kind: 'Articles', count: 3, titles: ['A', 'B']},
		{kind: 'Issues', count: 1, titles: ['Vol. 1']},
	]);
});

test('what is over', () => {
	expect(isFinished({status: 'running'})).toBe(false);
	expect(isFinished({status: 'failed'})).toBe(true);
});
