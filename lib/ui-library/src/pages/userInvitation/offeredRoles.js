let lastKey = 0;

/** A row for a role to offer. The key tells the rows apart while they are edited. */
export function createRow({userGroupId, startDate, isOnMasthead} = {}) {
	return {
		key: ++lastKey,
		userGroupId: userGroupId ?? '',
		startDate: startDate ?? '',
		isOnMasthead: isOnMasthead ?? null,
	};
}

/**
 * The roles that can be chosen in a row: not those that the person has and not
 * those that are chosen in another row.
 */
export function getAvailableUserGroups(userGroups, presentRoles, rows, row) {
	const taken = [
		...presentRoles
			.filter(({hasEnded}) => !hasEnded)
			.map(({userGroupId}) => userGroupId),
		...rows
			.filter(({key}) => key !== row.key)
			.map(({userGroupId}) => userGroupId),
	];

	return userGroups.filter(({id}) => !taken.includes(id));
}

const isReviewer = (userGroups, {userGroupId}) =>
	userGroups.find(({id}) => id === userGroupId)?.role === 'reviewer';

/**
 * What is missing in the rows, by the names that the API uses: `userGroups.0.startDate`.
 * Who invites has to say whether readers will see the person on the masthead.
 */
export function findMissing(rows, userGroups, isMastheadByRole) {
	const isEmpty = (value) => value === null || value === '';

	return rows.flatMap((row, index) =>
		[
			'userGroupId',
			'startDate',
			isMastheadByRole && !isReviewer(userGroups, row) && 'isOnMasthead',
		]
			.filter((field) => field && isEmpty(row[field]))
			.map((field) => `userGroups.${index}.${field}`),
	);
}

/** The rows as the API takes them */
export function toOffers(rows, userGroups, isMastheadByRole) {
	return rows.map((row) => ({
		userGroupId: row.userGroupId,
		startDate: row.startDate,
		// Whether reviewers are on the masthead is decided for all of them.
		isOnMasthead:
			isReviewer(userGroups, row) || (isMastheadByRole && !!row.isOnMasthead),
	}));
}
