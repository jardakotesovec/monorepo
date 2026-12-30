import {expect, test, vi} from 'vitest';
import {mergePeople, toDiscussionRequest} from './discussionForm.js';
import {
	getActivityTexts,
	getNextStep,
	getPersonLabel,
	getStageTitle,
	groupByStatus,
} from './discussions.js';

vi.stubGlobal('pkp', {
	localeKeys: {
		'common.me': 'Me',
		'submission.event.task.overdue': 'Overdue',
		'submission.queries.review': 'Review Tasks & Discussions',
	},
});

test('both reviews of a press have a title', () => {
	expect(getStageTitle('internalReview')).toBe('Review Tasks & Discussions');
	expect(getStageTitle('review')).toBe('Review Tasks & Discussions');
});

test('groupByStatus has a group for every status', () => {
	const closed = {id: 1, status: 'closed'};

	expect(groupByStatus([closed])).toEqual([
		{status: 'pending', items: []},
		{status: 'inProgress', items: []},
		{status: 'closed', items: [closed]},
	]);
});

test('getNextStep', () => {
	expect(getNextStep({type: 'task', status: 'pending'})).toBe('start');
	expect(getNextStep({type: 'discussion', status: 'pending'})).toBe('close');
	expect(getNextStep({type: 'task', status: 'inProgress'})).toBe('close');
	expect(getNextStep({type: 'discussion', status: 'closed'})).toBe('reopen');
});

test('getPersonLabel', () => {
	const person = {id: 3, name: 'Jane Doe', username: 'jdoe'};

	expect(getPersonLabel(person, 4)).toBe('Jane Doe (jdoe)');
	expect(getPersonLabel(person, 3)).toBe('Jane Doe (jdoe) (Me)');
});

test('mergePeople keeps those who take part but could not be chosen any more', () => {
	expect(mergePeople([{id: 1}, {id: 2}], [{id: 2}, {id: 3}])).toEqual([
		{id: 1},
		{id: 2},
		{id: 3},
	]);
});

test('toDiscussionRequest sends only what the kind and the state allow', () => {
	const values = {
		title: 'Maps',
		isTask: true,
		dueDate: '2026-03-01',
		responsibleId: 4,
		isStarted: false,
	};
	const context = {task: null, stage: 'review', templateId: 7};

	expect(toDiscussionRequest(values, context)).toEqual({
		title: 'Maps',
		type: 'task',
		dueDate: '2026-03-01',
		responsibleId: 4,
		isStarted: false,
		stage: 'review',
		templateId: 7,
	});
	expect(toDiscussionRequest({...values, isTask: false}, context)).toEqual({
		title: 'Maps',
		type: 'discussion',
		stage: 'review',
		templateId: 7,
	});
	const changes = {
		title: 'Maps',
		type: 'task',
		dueDate: '2026-03-01',
		responsibleId: 4,
	};
	expect(
		toDiscussionRequest(values, {...context, task: {id: 1, type: 'task'}}),
	).toEqual(changes);
	// A discussion that becomes a task can begin at once.
	expect(
		toDiscussionRequest(values, {
			...context,
			task: {id: 1, type: 'discussion'},
		}),
	).toEqual({...changes, isStarted: false});
});

test('getActivityTexts says first that a task is late', () => {
	const latestEvents = [{text: 'Answered'}, {text: 'Created'}];

	expect(getActivityTexts({isOverdue: false, latestEvents})).toEqual([
		'Answered',
		'Created',
	]);
	expect(getActivityTexts({isOverdue: true, latestEvents})).toHaveLength(1);
});
