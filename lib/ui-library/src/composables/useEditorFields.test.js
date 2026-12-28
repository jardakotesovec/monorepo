import {describe, expect, test} from 'vitest';
import {collectEditors} from './useEditorFields';

describe('collectEditors', () => {
	test('makes one list of the fields of all roles', () => {
		expect(
			collectEditors({
				title: {en: 'Articles'},
				editorsOfGroup3: [1, 2],
				editorsOfGroup5: [2],
			}),
		).toEqual({
			title: {en: 'Articles'},
			editors: [
				{userId: 1, userGroupId: 3},
				{userId: 2, userGroupId: 3},
				{userId: 2, userGroupId: 5},
			],
		});
	});

	test('an empty list removes everybody', () => {
		expect(collectEditors({editorsOfGroup3: []})).toEqual({editors: []});
	});
});
