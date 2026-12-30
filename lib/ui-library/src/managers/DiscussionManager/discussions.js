import {useLocalize} from '@/composables/useLocalize';

const {localize, t, tk} = useLocalize();

/**
 * Tasks and discussions, as the API gives them:
 * `{id, type, status, isOverdue, participants, …, can}`
 */

const titleKeys = {
	submission: tk('submission.queries.submission'),
	internalReview: tk('submission.queries.review'),
	review: tk('submission.queries.review'),
	copyediting: tk('submission.queries.editorial'),
	production: tk('submission.queries.production'),
};

export const statuses = ['pending', 'inProgress', 'closed'];

export function getStageTitle(stage) {
	return t(titleKeys[stage]);
}

export function isTask({type}) {
	return type === 'task';
}

/** The groups of the table. All of them are shown, also when there is nothing in them. */
export function groupByStatus(tasks) {
	return statuses.map((status) => ({
		status,
		items: tasks.filter((task) => task.status === status),
	}));
}

/** The state of a task for a Badge; without one it is new */
export function getStatusBadge(task) {
	if (!task) {
		return {
			text: t('common.new'),
			props: {icon: 'New', colorVariant: 'stage-in-review-bg'},
		};
	}
	if (task.isOverdue) {
		return {
			text: t('common.overdue'),
			props: {icon: 'Overdue', isWarnable: true},
		};
	}

	return {
		pending: {
			text: t('common.yetToBegin'),
			props: {icon: 'New', isPrimary: true},
		},
		inProgress: {
			text: t('common.inProgress'),
			props: {icon: 'InProgress', isPrimary: true},
		},
		closed: {
			text: t('common.closed'),
			props: {icon: 'Complete', isSuccess: true},
		},
	}[task.status];
}

/** The news about it. That a task is late is more important than what has happened. */
export function getActivityTexts({isOverdue, latestEvents}) {
	return isOverdue
		? [t('submission.event.task.overdue')]
		: latestEvents.map(({text}) => text);
}

/** What can be done next with the state: `start`, `close` or `reopen` */
export function getNextStep({status, type}) {
	if (status === 'closed') {
		return 'reopen';
	}

	return status === 'pending' && type === 'task' ? 'start' : 'close';
}

/** The question before a step is done */
export function getStepQuestion({type}, step) {
	return {
		task: {
			start: {
				title: t('task.startThisTask'),
				message: t('task.confirmStartTask'),
			},
			close: {
				title: t('task.closeThisTask'),
				message: t('task.confirmCloseTask'),
			},
			reopen: {
				title: t('task.reopenThisTask'),
				message: t('task.confirmReopenTask'),
			},
		},
		discussion: {
			close: {
				title: t('discussion.closeThisDiscussion'),
				message: t('discussion.confirmCloseDiscussion'),
			},
			reopen: {
				title: t('discussion.reopenThisDiscussion'),
				message: t('discussion.confirmReopenDiscussion'),
			},
		},
	}[type][step];
}

/** "Jane Doe (jdoe) (Me)" */
export function getPersonLabel({id, name, username}, currentUserId) {
	return [name, `(${username})`, id === currentUserId && `(${t('common.me')})`]
		.filter(Boolean)
		.join(' ');
}

/** What somebody does for the submission. Reviewers are no participants of it. */
export function getRoleNames({roles, reviews}) {
	return [
		...new Set([
			...roles.map((name) => localize(name)),
			...(reviews.length ? [t('user.role.reviewer')] : []),
		]),
	].join(t('common.commaListSeparator'));
}

/** "Round 1 - Open, Round 2 - Anonymous Reviewer/Disclosed Author" */
export function describeReviews({reviews}) {
	const methods = {
		anonymous: t('editor.submissionReview.anonymous'),
		doubleAnonymous: t('editor.submissionReview.doubleAnonymous'),
		open: t('editor.submissionReview.open'),
	};

	return reviews
		.map(
			({round, method}) =>
				`${t('common.reviewRoundNumber', {round})} - ${methods[method]}`,
		)
		.join(t('common.commaListSeparator'));
}
