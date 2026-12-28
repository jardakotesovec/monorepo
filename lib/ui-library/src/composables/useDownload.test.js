import {describe, expect, it} from 'vitest';
import {getFileName} from './useDownload.js';

describe('getFileName', () => {
	it('reads the name of the file from the header', () => {
		expect(getFileName('attachment; filename=articles.csv')).toBe(
			'articles.csv',
		);
		expect(getFileName('attachment; filename="my articles.csv"')).toBe(
			'my articles.csv',
		);
	});

	it('prefers the name with all letters', () => {
		expect(
			getFileName(
				`attachment; filename=resume.csv; filename*=utf-8''r%C3%A9sum%C3%A9.csv`,
			),
		).toBe('résumé.csv');
	});

	it('has a name in any case', () => {
		expect(getFileName(null)).toBe('download');
	});
});
