import {describe, expect, test} from 'vitest';
import {getFormLocales, toJournalRequest} from './journalForm.js';

const site = {
	locales: [
		{code: 'en', name: 'English'},
		{code: 'fr_CA', name: 'Français'},
	],
};

describe('getFormLocales', () => {
	test('a new journal can be described in all languages of the site', () => {
		expect(getFormLocales(site)).toEqual([
			{key: 'en', label: 'English'},
			{key: 'fr_CA', label: 'Français'},
		]);
	});

	test('a journal is described in its own languages, also in those the site has no more', () => {
		expect(getFormLocales(site, {formLocales: ['fr_CA', 'de']})).toEqual([
			{key: 'fr_CA', label: 'Français'},
			{key: 'de', label: 'de'},
		]);
	});
});

test('a journal without a country says so', () => {
	expect(toJournalRequest({path: 'a', country: ''})).toEqual({
		path: 'a',
		country: null,
	});
});
