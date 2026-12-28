import {describe, expect, it} from 'vitest';
import {getChanges, toFieldErrors, withoutProperties} from './problems.js';

const problems = [
	{property: 'title', locale: 'en', message: 'Required'},
	{property: 'title', locale: 'fr_CA', message: 'Too long'},
	{property: 'pages', locale: null, message: 'Wrong'},
	{property: 'files', locale: null, message: 'Missing'},
];

describe('problems', () => {
	it('gives each field its own', () => {
		const fields = [
			{name: 'title', isMultilingual: true},
			{name: 'pages'},
			{name: 'abstract', isMultilingual: true},
		];
		expect(toFieldErrors(problems, fields)).toEqual({
			title: {en: ['Required'], fr_CA: ['Too long']},
			pages: ['Wrong'],
		});
	});

	it('forgets those of values that were changed', () => {
		expect(
			withoutProperties(problems, ['title', 'pages']).map(
				({property}) => property,
			),
		).toEqual(['files']);
	});

	it('finds what was changed', () => {
		expect(
			getChanges(
				{title: {en: 'Seals'}, categoryIds: [1], source: {}},
				{title: {en: 'Whales'}, categoryIds: [1], source: {}},
			),
		).toEqual({title: {en: 'Whales'}});
	});
});
