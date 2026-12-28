import {describe, expect, test, vi} from 'vitest';
import {
	fillPlaceholders,
	getLetterLocales,
	getLetterText,
	splitAddresses,
	toLetterFieldErrors,
} from './letter';

// The tests run without a browser.
vi.stubGlobal(
	'DOMParser',
	class {
		parseFromString = (html) => ({
			body: {
				textContent: html.replace(/<[^>]*>/g, '').replaceAll('&amp;', '&'),
			},
		});
	},
);

const letter = {
	templates: [
		{
			key: 'REVIEW_REQUEST',
			subject: {en: 'Review {$title}', fr_CA: 'Évaluer {$title}'},
			body: {en: 'By {$dueDate}, {$name}', fr_CA: 'Avant {$dueDate}'},
		},
		{key: 'OTHER', subject: {fr_CA: 'Autre'}, body: {fr_CA: 'Bonjour {$name}'}},
	],
	variables: {
		en: {title: 'Tides &amp; <em>Shores</em>', name: 'Rosa $& Reader'},
		fr_CA: {title: 'Marées', name: 'Rosa'},
	},
};

describe('letter', () => {
	test('fills in what is known and leaves the rest', () => {
		expect(getLetterText(letter, 'REVIEW_REQUEST', 'en')).toEqual({
			subject: 'Review Tides & Shores',
			body: 'By {$dueDate}, Rosa $& Reader',
		});
		expect(fillPlaceholders(null)).toBe('');
	});

	test('takes another language when a template is not translated', () => {
		expect(getLetterText(letter, 'OTHER', 'en').body).toBe('Bonjour Rosa');
		expect(getLetterText(letter, 'NONE', 'en').body).toBe('');
	});

	test('begins with the language of the interface', () => {
		expect(getLetterLocales(letter, ['fr_CA', 'en'])).toEqual(['fr_CA', 'en']);
		expect(getLetterLocales({templates: [], variables: {}})).toEqual([]);
	});

	test('offers only languages of the journal', () => {
		const {templates, variables} = letter;
		expect(
			getLetterLocales({templates, variables: {en: variables.en}}),
		).toEqual(['en']);
	});

	test('splits addresses however they were separated', () => {
		expect(
			splitAddresses(' a@example.org, b@example.org;c@example.org\n'),
		).toEqual(['a@example.org', 'b@example.org', 'c@example.org']);
		expect(splitAddresses('')).toEqual([]);
	});

	test('puts errors to the fields they are about', () => {
		expect(
			toLetterFieldErrors({
				status: 422,
				errors: {'message.cc.0': ['Wrong'], 'message.body': ['Required']},
			}),
		).toEqual({status: 422, errors: {cc: ['Wrong'], body: ['Required']}});
		expect(toLetterFieldErrors(null)).toBe(null);
	});
});
