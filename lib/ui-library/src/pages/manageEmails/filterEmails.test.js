import {describe, expect, test} from 'vitest';
import {filterEmails, hasEmails} from './filterEmails.js';

const emails = [
	{
		key: 'REVIEW_REQUEST',
		name: 'Review Request',
		description: 'Asks a reviewer.',
		groups: ['review'],
		sentBy: ['sectionEditor', 'assistant'],
		sentTo: ['reviewer'],
	},
	{
		key: 'REVIEW_REMIND_AUTO',
		name: 'Reminder',
		description: 'Reminds of a late review.',
		groups: ['review'],
		sentBy: [],
		sentTo: ['reviewer'],
	},
	{
		key: 'USER_REGISTER',
		name: 'Account Created',
		description: 'Welcomes a user.',
		groups: ['other'],
		sentBy: ['sectionEditor'],
		sentTo: ['author', 'reader'],
	},
];

const keys = (options) =>
	filterEmails(emails, {searchPhrase: '', filters: {}, ...options}).map(
		({key}) => key,
	);

describe('filterEmails', () => {
	test('shows all without a phrase and filters', () => {
		expect(keys({})).toHaveLength(3);
		expect(keys({filters: {groups: []}})).toHaveLength(3);
	});

	test('searches names and descriptions', () => {
		expect(keys({searchPhrase: ' review '})).toEqual([
			'REVIEW_REQUEST',
			'REVIEW_REMIND_AUTO',
		]);
		expect(keys({searchPhrase: 'WELCOMES'})).toEqual(['USER_REGISTER']);
	});

	test('narrows down with every filter, in which either value counts', () => {
		expect(keys({filters: {sentBy: ['sectionEditor']}})).toHaveLength(2);
		expect(
			keys({filters: {sentBy: ['sectionEditor'], groups: ['review']}}),
		).toEqual(['REVIEW_REQUEST']);
		expect(keys({filters: {sentTo: ['author', 'reader']}})).toEqual([
			'USER_REGISTER',
		]);
		expect(keys({filters: {sentTo: ['author', 'reviewer']}})).toHaveLength(3);
		expect(
			keys({filters: {sentTo: ['author', 'reviewer'], groups: ['other']}}),
		).toEqual(['USER_REGISTER']);
	});

	test('knows what nobody sends', () => {
		expect(keys({filters: {sentBy: ['system']}})).toEqual([
			'REVIEW_REMIND_AUTO',
		]);
	});
});

test('a choice of a filter without emails is not offered', () => {
	expect(hasEmails(emails, 'groups', 'review')).toBe(true);
	expect(hasEmails(emails, 'groups', 'production')).toBe(false);
	expect(hasEmails(emails, 'sentBy', 'system')).toBe(true);
	expect(hasEmails(emails.slice(2), 'sentBy', 'system')).toBe(false);
});
