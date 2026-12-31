import {describe, expect, test} from 'vitest';
import {isContextNamed} from './isContextNamed.js';

describe('isContextNamed', () => {
	const physics = {id: 1, path: 'physics', name: 'Physics Today'};
	const biology = {id: 2, path: 'biology', name: 'Biology Today'};
	/** As the API sends it, see NotificationResource */
	const notification = {id: 7, text: 'A new task', context: physics};

	test('somebody with several of them', () => {
		const contexts = [physics, biology];

		expect(isContextNamed(notification, {contexts, context: physics})).toBe(
			true,
		);
		expect(isContextNamed(notification, {contexts, context: null})).toBe(true);
	});

	test('somebody with one', () => {
		const contexts = [physics];

		expect(isContextNamed(notification, {contexts, context: physics})).toBe(
			false,
		);
		expect(isContextNamed(notification, {contexts, context: null})).toBe(true);
		expect(
			isContextNamed(
				{...notification, context: biology},
				{contexts, context: physics},
			),
		).toBe(true);
	});

	test('a notification of the site', () => {
		expect(
			isContextNamed(
				{...notification, context: null},
				{contexts: [physics, biology], context: physics},
			),
		).toBe(false);
	});
});
