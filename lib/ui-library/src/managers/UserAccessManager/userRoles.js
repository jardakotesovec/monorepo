/** The roles of a user that have not ended, those that begin later included. */
export function getPresentRoles(user) {
	return user.roles.filter(({hasEnded}) => !hasEnded);
}
