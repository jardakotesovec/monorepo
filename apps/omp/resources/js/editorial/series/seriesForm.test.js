import {expect, it, vi} from 'vitest';
import {toSeriesRequest} from './seriesForm.js';

vi.mock('@/pages/workflow/publication/publicationForms.js', () => ({}));
vi.mock('@/components/Form/editors', () => ({TEXT_EDITOR: {}}));
vi.mock('../settingsFields.js', () => ({}));

it('sends what is ticked as properties, and the editors as one list', () => {
	expect(
		toSeriesRequest({
			path: 'green',
			switches: ['isFeatured'],
			editorsOfGroup4: [9],
		}),
	).toEqual({
		path: 'green',
		editors: [{userId: 9, userGroupId: 4}],
		isInactive: false,
		isEditorRestricted: false,
		isFeatured: true,
	});
});
