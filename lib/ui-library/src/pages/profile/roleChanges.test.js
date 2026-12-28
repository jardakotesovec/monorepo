import {expect, test} from 'vitest';
import {findRoleChanges} from './roleChanges.js';

test('only what changed is sent', () => {
	const roles = [
		{userGroupId: 1, hasRole: true},
		{userGroupId: 2, hasRole: true},
		{userGroupId: 3, hasRole: false},
		{userGroupId: 4, hasRole: false},
	];
	const ids = (list) => list.map(({userGroupId}) => userGroupId);
	const {join, leave} = findRoleChanges(roles, [1, 3]);
	expect(ids(join)).toEqual([3]);
	expect(ids(leave)).toEqual([2]);
});
