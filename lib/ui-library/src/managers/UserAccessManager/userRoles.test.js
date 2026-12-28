import {expect, test} from 'vitest';
import {getPresentRoles} from './userRoles.js';

test('roles that begin later are present, those that ended are not', () => {
	const roles = [
		{id: 1, isActive: false, hasEnded: false},
		{id: 2, isActive: false, hasEnded: true},
		{id: 3, isActive: true, hasEnded: false},
	];
	expect(getPresentRoles({roles}).map(({id}) => id)).toEqual([1, 3]);
});
