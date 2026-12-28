import {describe, expect, test} from 'vitest';
import {getDocumentType} from './documentTypes';

describe('getDocumentType', () => {
	test.each([
		['application/pdf', 'pdf'],
		['application/msword', 'word'],
		[
			'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'word',
		],
		[
			'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'excel',
		],
		[
			'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'powerpoint',
		],
		['text/csv', 'excel'],
		['application/epub+zip', 'epub'],
		['image/svg+xml', 'image'],
		['application/xhtml+xml', 'html'],
		['text/xml', 'xml'],
		['application/zip', 'zip'],
		['text/plain', 'text'],
		['application/octet-stream', 'default'],
		[null, 'default'],
	])('%s is %s', (mimeType, type) => {
		expect(getDocumentType(mimeType)).toBe(type);
	});
});
