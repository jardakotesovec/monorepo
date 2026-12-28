import {describe, expect, test} from 'vitest';
import {fromOptions, toOptions} from './sectionOptions';

const section = {
	isInactive: false,
	abstractsNotRequired: true,
	isEditorRestricted: false,
	hideTitle: false,
	hideAuthor: true,
	isPeerReviewed: false,
};

describe('options of a section', () => {
	test('has what is ticked in the form', () => {
		expect(toOptions(section)).toEqual([
			'abstractsNotRequired',
			'hideAuthor',
			'isNotReviewed',
		]);
	});

	test('gives the same section back', () => {
		expect(
			fromOptions({title: {en: 'Articles'}, options: toOptions(section)}),
		).toEqual({title: {en: 'Articles'}, ...section});
	});
});
