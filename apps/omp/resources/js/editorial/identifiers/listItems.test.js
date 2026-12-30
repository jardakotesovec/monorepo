import {expect, it, vi} from 'vitest';
import {listItems} from './listItems.js';

vi.mock('@/utils/i18n', () => ({localize: ({en}) => en}));

const book = {
	book: {id: 1, label: 'Publication'},
	chapters: [{id: 7, fullTitle: {en: 'Moss in spring'}}],
	formats: [
		{id: 3, name: {en: 'PDF'}, files: [{id: 12, name: {en: 'Moss.pdf'}}]},
		{id: 4, name: {en: 'Hardback'}, files: []},
	],
};
const labelsOf = (...kinds) =>
	listItems({...book, kinds}).map(({label}) => label);

it('has everything that a book consists of', () => {
	expect(labelsOf('publication', 'chapter', 'representation', 'file')).toEqual([
		'Publication',
		'Moss in spring',
		'PDF',
		'PDF / Moss.pdf',
		'Hardback',
	]);
});

it('leaves out what no identifier is for', () => {
	expect(labelsOf('chapter')).toEqual(['Moss in spring']);
	expect(labelsOf()).toEqual([]);
});
