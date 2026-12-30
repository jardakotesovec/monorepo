import {expect, it} from 'vitest';
import {toSectionRequest} from './sectionForm.js';

it('sends what is ticked as properties, and the editors as one list', () => {
	expect(
		toSectionRequest({
			path: 'biology',
			switches: ['isInactive'],
			editorsOfGroup4: [9],
		}),
	).toEqual({
		path: 'biology',
		editors: [{userId: 9, userGroupId: 4}],
		isInactive: true,
		abstractsNotRequired: false,
		isEditorRestricted: false,
	});
});
