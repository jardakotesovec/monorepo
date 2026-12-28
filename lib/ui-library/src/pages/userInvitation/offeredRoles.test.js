import {describe, expect, test} from 'vitest';
import {
	createRow,
	findMissing,
	getAvailableUserGroups,
	toOffers,
} from './offeredRoles.js';

const userGroups = [
	{id: 1, role: 'manager'},
	{id: 2, role: 'reviewer'},
	{id: 3, role: 'author'},
];

describe('offeredRoles', () => {
	test('a role is not offered twice', () => {
		const rows = [createRow({userGroupId: 2}), createRow()];
		const present = [
			{userGroupId: 1, hasEnded: false},
			{userGroupId: 3, hasEnded: true},
		];
		const idsFor = (row) =>
			getAvailableUserGroups(userGroups, present, rows, row).map(({id}) => id);

		expect(idsFor(rows[0])).toEqual([2, 3]);
		expect(idsFor(rows[1])).toEqual([3]);
	});

	test('names what is missing as the API does', () => {
		expect(
			findMissing(
				[createRow({userGroupId: 1, startDate: '2026-05-01'}), createRow()],
				userGroups,
				false,
			),
		).toEqual(['userGroups.1.userGroupId', 'userGroups.1.startDate']);
	});

	test('the masthead has to be decided, but not for reviewers', () => {
		const row = (values) => createRow({startDate: '2026-05-01', ...values});
		expect(
			findMissing(
				[
					row({userGroupId: 1}),
					row({userGroupId: 2}),
					row({userGroupId: 3, isOnMasthead: false}),
				],
				userGroups,
				true,
			),
		).toEqual(['userGroups.0.isOnMasthead']);
	});

	test('the masthead is a choice only where the journal goes by roles', () => {
		const rows = [
			createRow({userGroupId: 2, startDate: '2026-05-01'}),
			createRow({userGroupId: 1, startDate: '2026-05-01', isOnMasthead: true}),
		];
		expect(toOffers(rows, userGroups, true).map((o) => o.isOnMasthead)).toEqual(
			[true, true],
		);
		expect(toOffers(rows, userGroups, false)).toEqual([
			{userGroupId: 2, startDate: '2026-05-01', isOnMasthead: true},
			{userGroupId: 1, startDate: '2026-05-01', isOnMasthead: false},
		]);
	});
});
