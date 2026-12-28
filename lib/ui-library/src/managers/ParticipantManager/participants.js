/** Who decides comes first. */
const roleOrder = ['manager', 'sectionEditor', 'assistant', 'author'];

/** In the order of what they may do, and those of the same group together */
export function sortParticipants(participants) {
	const rank = ({userGroup}) => {
		const index = roleOrder.indexOf(userGroup.role);
		return index === -1 ? roleOrder.length : index;
	};

	return [...participants].sort(
		(a, b) =>
			rank(a) - rank(b) || a.userGroup.id - b.userGroup.id || a.id - b.id,
	);
}

/** Is there anything that can be changed about somebody's assignment? */
export function canEditParticipant({can}) {
	return can.changeRecommendOnly || can.changeMetadataAccess;
}

/** Where somebody finds the submission after signing in */
export function getDashboardPath({userGroup}) {
	return userGroup.role === 'author'
		? 'dashboard/mySubmissions'
		: 'dashboard/editorial';
}
