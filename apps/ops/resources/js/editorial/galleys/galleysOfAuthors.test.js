import {expect, it, vi} from 'vitest';
import {galleysOfAuthors} from './galleysOfAuthors.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));
vi.mock('@/composables/useModal', () => ({useModal: vi.fn()}));
vi.mock('./GalleyViewModal.vue', () => ({default: {}}));

it('lets those look at a galley who cannot change it', () => {
	const names = (manageGalleys) =>
		galleysOfAuthors
			.getItemActions([{name: 'galleyMoreInfo'}], {
				publication: {can: {manageGalleys}},
			})
			.map(({name}) => name);

	expect(names(true)).toEqual(['galleyMoreInfo']);
	expect(names(false)).toEqual(['galleyView', 'galleyMoreInfo']);
});
