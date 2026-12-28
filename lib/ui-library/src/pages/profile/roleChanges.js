/** Which roles are new and which are given back, by the ids that are ticked now */
export function findRoleChanges(roles, chosenIds) {
	return {
		join: roles.filter(
			({userGroupId, hasRole}) => !hasRole && chosenIds.includes(userGroupId),
		),
		leave: roles.filter(
			({userGroupId, hasRole}) => hasRole && !chosenIds.includes(userGroupId),
		),
	};
}
