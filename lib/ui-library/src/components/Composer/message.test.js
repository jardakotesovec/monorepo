import {describe, expect, test, vi} from 'vitest';
import {
	createMessage,
	getMissingFields,
	getSnippet,
	toLetterRequest,
} from './message.js';

// The tests run without a browser.
vi.stubGlobal(
	'DOMParser',
	class {
		parseFromString = (html) => ({
			body: {textContent: html.replace(/<[^>]*>/g, '')},
		});
	},
);

const letter = {
	templates: [
		{
			key: 'ACCEPT',
			subject: {en: 'About {$title}', fr_CA: 'Sur {$title}'},
			body: {en: '<p>Dear {$name}</p>', fr_CA: '<p>Bonjour</p>'},
		},
	],
	variables: {en: {title: 'Oysters'}, fr_CA: {title: 'Huitres'}},
};

describe('createMessage', () => {
	test('begins with the usual text in the first language that there is', () => {
		expect(createMessage(letter, [3], ['cs', 'fr_CA'])).toMatchObject({
			locale: 'fr_CA',
			recipientIds: [3],
			subject: 'Sur Huitres',
			body: '<p>Bonjour</p>',
			attachments: [],
		});
	});
	test('is empty without a template', () => {
		expect(
			createMessage({templates: [], variables: {}}, [], ['en']),
		).toMatchObject({locale: 'en', subject: '', body: ''});
	});
});

describe('toLetterRequest', () => {
	const message = {
		locale: 'en',
		recipientIds: [1],
		subject: 'S',
		body: 'B',
		cc: '',
		bcc: '',
		attachments: [],
	};
	test('leaves out what is empty', () => {
		expect(toLetterRequest(message)).toEqual({
			locale: 'en',
			recipientIds: [1],
			subject: 'S',
			body: 'B',
		});
	});
	test('has copies and files', () => {
		expect(
			toLetterRequest({
				...message,
				cc: 'a@example.org',
				attachments: [{source: 'upload', id: 5}],
			}),
		).toMatchObject({cc: ['a@example.org'], uploadIds: [5]});
	});
});

test('getMissingFields', () => {
	expect(
		getMissingFields({recipientIds: [], subject: ' ', body: '<p> </p>'}),
	).toEqual(['recipientIds', 'subject', 'body']);
	expect(
		getMissingFields({recipientIds: [1], subject: 'S', body: '<p>B</p>'}),
	).toEqual([]);
});

test('getSnippet', () => {
	expect(getSnippet('<p>Dear  <b>a</b>ll,</p><p>we</p>')).toBe('Dear all, we');
	expect(getSnippet(`<p>${'word '.repeat(30)}</p>`, 10)).toBe('word word...');
});
