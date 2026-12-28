import {describe, expect, test} from 'vitest';
import {
	getPossibleOptions,
	getPossibleStages,
	toUserGroupRequest,
} from './roleLevels.js';

describe('roleLevels', () => {
	test('stages of a permission level', () => {
		expect(getPossibleStages('reviewer')).toEqual(['review']);
		expect(getPossibleStages('reader')).toEqual([]);
		expect(getPossibleStages('assistant')).toHaveLength(4);
	});

	test('nobody registers as an editor', () => {
		expect(getPossibleOptions('sectionEditor').permitSelfRegistration).toBe(
			false,
		);
		expect(getPossibleOptions('author').permitSelfRegistration).toBe(true);
	});

	test('what was ticked for another level is not sent', () => {
		const values = {
			name: {en: 'Reviewer'},
			recommendOnly: true,
			permitSettings: true,
			permitSelfRegistration: true,
			permitMetadataEdit: true,
			isOnMasthead: true,
			stages: ['submission', 'review'],
		};
		expect(toUserGroupRequest(values, 'reviewer')).toEqual({
			...values,
			recommendOnly: false,
			permitSettings: false,
			stages: ['review'],
		});
	});

	test('managers always edit metadata', () => {
		expect(
			toUserGroupRequest({permitMetadataEdit: false}, 'manager')
				.permitMetadataEdit,
		).toBe(true);
	});
});
