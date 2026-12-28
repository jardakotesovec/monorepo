import {describe, expect, test, vi} from 'vitest';
import {
	createInput,
	getMissing,
	getReturnPath,
	groupErrors,
	toDecisionRequest,
} from './decisionSteps.js';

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
	recipients: [
		{id: 4, name: 'Alex Author'},
		{id: 5, name: 'Bo Author'},
	],
	templates: [
		{
			key: 'EDITOR_DECISION_ACCEPT',
			name: 'Accept',
			subject: {en: 'Accepted'},
			body: {en: '<p>Dear {$recipientName}</p>'},
		},
	],
	variables: {en: {recipientName: 'Alex Author, Bo Author'}},
	placeholders: [],
};
const decision = {
	type: 'accept',
	reviewRoundId: 9,
	fee: {amount: '100.00', currency: 'USD'},
	letters: {authors: letter, reviewers: letter, editors: null},
	files: {
		lists: [
			{fileStage: 'copyedited', isSelected: true, files: [{id: 1}, {id: 2}]},
			{fileStage: 'copyeditingDraft', isSelected: false, files: [{id: 3}]},
		],
	},
};

describe('createInput', () => {
	test('starts with the usual letters and files', () => {
		const input = createInput(decision);

		expect(Object.keys(input.messages)).toEqual(['authors', 'reviewers']);
		expect(input.messages.authors).toMatchObject({
			subject: 'Accepted',
			body: '<p>Dear Alex Author, Bo Author</p>',
			recipientIds: [4, 5],
		});
		expect(input.fileIds).toEqual([1, 2]);
	});

	test('a decision without letters and files', () => {
		const input = createInput({letters: {}, files: null});

		expect(input.messages).toEqual({});
		expect(input.fileIds).toEqual([]);
	});
});

describe('toDecisionRequest', () => {
	test('leaves out the letters that were skipped', () => {
		const input = {...createInput(decision), skippedIds: ['reviewers']};
		const request = toDecisionRequest(decision, input);

		expect(request).toMatchObject({
			decision: 'accept',
			reviewRoundId: 9,
			requestFee: true,
			fileIds: [1, 2],
		});
		expect(Object.keys(request.letters)).toEqual(['authors']);
	});

	test('sends only what the decision has', () => {
		const plain = {type: 'decline', letters: {}, fee: null, files: null};

		expect(toDecisionRequest(plain, createInput(plain))).toEqual({
			decision: 'decline',
		});
	});
});

test('getMissing', () => {
	const input = createInput(decision);
	input.messages.authors.subject = ' ';
	input.messages.reviewers.recipientIds = [];

	expect(getMissing(input)).toEqual({
		authors: ['subject'],
		reviewers: ['recipientIds'],
	});
	expect(getMissing({...input, skippedIds: ['authors', 'reviewers']})).toEqual(
		{},
	);
});

test('groupErrors', () => {
	expect(
		groupErrors({
			'letters.authors.subject': ['required'],
			'letters.authors.uploadIds.0': ['gone'],
			'letters.authors.libraryFileIds.1': ['gone'],
			'fileIds.2': ['not possible'],
			decision: ['unknown'],
		}),
	).toEqual({
		authors: {subject: ['required'], attachments: ['gone']},
		files: {fileIds: ['not possible']},
		'': {decision: ['unknown']},
	});
	expect(groupErrors(undefined)).toEqual({});
});

test('getReturnPath', () => {
	expect(getReturnPath('/dashboard/editorial?a=1')).toBe(
		'/dashboard/editorial?a=1',
	);
	for (const other of ['//example.org', '/\\example.org', 'x', '', undefined]) {
		expect(getReturnPath(other)).toBeNull();
	}
});
