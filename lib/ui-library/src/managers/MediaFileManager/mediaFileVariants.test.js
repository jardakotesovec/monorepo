import {describe, expect, test} from 'vitest';
import {
	getCandidates,
	getCounterpart,
	getLinkChanges,
	getLinks,
	groupFiles,
} from './mediaFileVariants';

const image = {id: 10, supportsFileVariants: true};
const files = [
	{
		id: 1,
		genreId: 10,
		genre: image,
		variantType: 'highResolution',
		variantGroupId: 7,
	},
	{id: 2, genreId: 10, genre: image, variantType: 'web', variantGroupId: 7},
	{id: 3, genreId: 10, genre: image, variantType: 'web', variantGroupId: null},
	{
		id: 4,
		genreId: 10,
		genre: image,
		variantType: 'highResolution',
		variantGroupId: null,
	},
	{
		id: 5,
		genreId: 11,
		genre: {supportsFileVariants: false},
		variantType: 'web',
		variantGroupId: null,
	},
];
const ids = (list) => list.map(({id}) => id);

describe('variants of media files', () => {
	test('are together, the one for the web first, below what is newer', () => {
		expect(groupFiles(files).map((group) => ids(group.files))).toEqual([
			[5],
			[4],
			[3],
			[2, 1],
		]);
	});

	test('are linked with the other resolution of the same type', () => {
		expect(getCounterpart(files[0], files).id).toBe(2);
		expect(getCounterpart(files[2], files)).toBeUndefined();
		expect(ids(getCandidates(files[1], files))).toEqual([1, 4]);
		expect(ids(getCandidates(files[3], files))).toEqual([2, 3]);
	});

	test('are only sent when they changed, unlinking first', () => {
		const present = getLinks(files);
		expect(present).toEqual({2: 1, 3: ''});
		expect(getLinkChanges({2: 1}, present)).toEqual([]);
		expect(getLinkChanges({3: '1'}, present)).toEqual([
			{id: 2, variantFileId: null},
			{id: 3, variantFileId: 1},
		]);
	});
});
