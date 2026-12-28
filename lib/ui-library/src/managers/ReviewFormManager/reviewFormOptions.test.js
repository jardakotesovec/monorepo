import {describe, expect, test} from 'vitest';
import {
	addOption,
	moveOption,
	removeOption,
	toOptions,
	toTextsByLocale,
} from './reviewFormOptions.js';

describe('reviewFormOptions', () => {
	const options = [{en: 'Yes', fr_CA: 'Oui'}, {en: 'No'}];
	const texts = {en: ['Yes', 'No'], fr_CA: ['Oui', '']};

	test('every language has a place for every option', () => {
		expect(toTextsByLocale(options, ['en', 'fr_CA'])).toEqual(texts);
		expect(toTextsByLocale([], ['en'])).toEqual({en: []});
	});

	test('options without any text are not sent', () => {
		expect(toOptions({en: ['Yes', ' ', ''], fr_CA: ['', '', 'Non']})).toEqual([
			{en: 'Yes', fr_CA: ''},
			{en: '', fr_CA: 'Non'},
		]);
		expect(toOptions(undefined)).toEqual([]);
	});

	test('all languages change together', () => {
		expect(addOption(texts)).toEqual({
			en: ['Yes', 'No', ''],
			fr_CA: ['Oui', '', ''],
		});
		expect(removeOption(texts, 0)).toEqual({en: ['No'], fr_CA: ['']});
		expect(moveOption(texts, 1, 0)).toEqual({
			en: ['No', 'Yes'],
			fr_CA: ['', 'Oui'],
		});
		expect(moveOption(texts, 0, -1)).toEqual(texts);
		expect(moveOption(texts, 1, 2)).toEqual(texts);
	});
});
