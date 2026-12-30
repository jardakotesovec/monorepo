import {describe, expect, test} from 'vitest';
import {toAccount, toChanges} from './useUserAccountForm.js';

describe('useUserAccountForm', () => {
	test('an empty password leaves the present one', () => {
		expect(toChanges({email: 'a@b.c', password: '', interests: []})).toEqual({
			email: 'a@b.c',
			interests: [],
		});
	});

	test('interests are sent as words, new ones and those that were loaded', () => {
		expect(
			toChanges({password: 'secret', interests: [{name: 'birds'}, 'optics']}),
		).toEqual({password: 'secret', interests: ['birds', 'optics']});
	});

	test('a server does not ask for interests, and those of the account stay', () => {
		expect(toChanges({email: 'a@b.c', password: ''})).toEqual({email: 'a@b.c'});
	});

	test('the masthead is only about roles that the person has', () => {
		const values = {password: '', interests: [], userGroupIds: [2, 3]};
		expect(
			toChanges({...values, mastheadUserGroupIds: [1, 3]}).mastheadUserGroupIds,
		).toEqual([3]);
		expect(toChanges(values)).not.toHaveProperty('mastheadUserGroupIds');
	});

	test('who chooses their password gets a link in any case', () => {
		const values = {
			username: 'ana',
			interests: [],
			password: 'typed before',
			mustChangePassword: true,
			notify: false,
		};
		expect(toAccount({...values, generatePassword: true})).toEqual({
			username: 'ana',
			interests: [],
		});
		expect(toAccount({...values, generatePassword: false})).toEqual({
			...values,
			interests: [],
		});
	});
});
