import {describe, expect, test, vi} from 'vitest';
import {toAttachment, toAttachmentIds} from './attachments';

vi.stubGlobal('pkp', {
	context: {currentLocale: 'en', primaryLocale: 'en'},
});

describe('toAttachment', () => {
	test('files of the submission have a name for each language, uploads one', () => {
		expect(
			toAttachment('submissionFile', {
				id: 4,
				name: {en: 'Article.pdf'},
				mimeType: 'application/pdf',
				url: '/files/4',
				genre: {},
			}),
		).toEqual({
			key: 'submissionFile-4',
			source: 'submissionFile',
			id: 4,
			name: 'Article.pdf',
			mimeType: 'application/pdf',
			url: '/files/4',
		});
		expect(toAttachment('upload', {id: 9, name: 'a.txt'})).toMatchObject({
			key: 'upload-9',
			name: 'a.txt',
			url: null,
		});
	});
});

describe('toAttachmentIds', () => {
	test('sorts the ids by where the files are from', () => {
		expect(
			toAttachmentIds([
				{source: 'upload', id: 1},
				{source: 'libraryFile', id: 1},
				{source: 'upload', id: 2},
			]),
		).toEqual({uploadIds: [1, 2], libraryFileIds: [1]});
	});
	test('leaves out what is part of the message already', () => {
		expect(toAttachmentIds([{source: 'present', id: 1}])).toEqual({});
	});
	test('is empty without files', () => {
		expect(toAttachmentIds([])).toEqual({});
	});
});
