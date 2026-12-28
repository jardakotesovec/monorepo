import {describe, expect, test} from 'vitest';
import {fileLists, getFileList, getFileOwner, groupByList} from './fileLists';

describe('getFileOwner', () => {
	const ids = {reviewRoundId: 4, reviewAssignmentId: 7};

	test('files of the review belong to a round', () => {
		expect(getFileOwner('reviewFile', ids)).toEqual({reviewRoundId: 4});
		expect(getFileOwner('reviewRevision', ids)).toEqual({reviewRoundId: 4});
	});
	test('files of a reviewer belong to the review', () => {
		expect(getFileOwner('reviewAttachment', ids)).toEqual({
			reviewAssignmentId: 7,
		});
	});
	test('the others belong to the submission alone', () => {
		expect(getFileOwner('copyedited', ids)).toEqual({});
	});
});

describe('getFileList', () => {
	test('finds the list by the place of its files', () => {
		expect(getFileList('productionReady')).toBe(
			fileLists.PRODUCTION_READY_FILES,
		);
	});
	test('some files are in no list', () => {
		expect(getFileList('galley')).toBeUndefined();
	});
});

describe('groupByList', () => {
	test('a list can have a shorter name among others', () => {
		const [group] = groupByList([{id: 1, fileStage: 'reviewRevision'}]);
		expect(group.titleKey).toBe('editor.submission.revisions');
	});

	const files = [
		{id: 1, fileStage: 'copyedited', reviewRoundId: null},
		{id: 2, fileStage: 'reviewFile', reviewRoundId: 5},
		{id: 3, fileStage: 'reviewFile', reviewRoundId: 4},
		{id: 4, fileStage: 'submission', reviewRoundId: null},
		{id: 5, fileStage: 'galley', reviewRoundId: null},
		{id: 6, fileStage: 'reviewFile', reviewRoundId: 4},
	];

	test('sorts files by list and round, and leaves out those of no list', () => {
		const groups = groupByList(files, [
			{id: 4, round: 1},
			{id: 5, round: 2},
		]);

		expect(
			groups.map(({key, round, files}) => [
				key,
				round,
				files.map(({id}) => id),
			]),
		).toEqual([
			['submission', undefined, [4]],
			['reviewFile-4', 1, [3, 6]],
			['reviewFile-5', 2, [2]],
			['copyedited', undefined, [1]],
		]);
	});
});
