import {describe, expect, test} from 'vitest';
import {getLatestStep, getReviewHistory} from './reviewHistory';

const labels = (reviewAssignment) =>
	getReviewHistory(reviewAssignment, (key) => key.split('.').pop()).map(
		({label}) => label,
	);

describe('getLatestStep', () => {
	test('is the last step, not what happened last', () => {
		const step = (reviewAssignment) =>
			getLatestStep(reviewAssignment, (key) => key.split('.').pop()).label;
		const reviewAssignment = {
			assignedAt: '2026-01-01T10:00:00+00:00',
			answeredAt: '2026-01-02T10:00:00+00:00',
			remindedAt: '2026-01-09T10:00:00+00:00',
		};

		expect(step(reviewAssignment)).toBe('requestAccepted');
		expect(
			step({
				...reviewAssignment,
				submittedAt: '2026-01-10T10:00:00+00:00',
				thankedAt: '2026-01-11T10:00:00+00:00',
				confirmedAt: '2026-01-12T10:00:00+00:00',
			}),
		).toBe('reviewerThanked');
	});
});

describe('getReviewHistory', () => {
	test('has only what happened, in the order of the dates', () => {
		expect(
			labels({
				assignedAt: '2026-01-01T10:00:00+00:00',
				answeredAt: '2026-01-02T10:00:00+00:00',
				remindedAt: '2026-01-09T10:00:00+00:00',
				submittedAt: null,
			}),
		).toEqual(['requestSent', 'requestAccepted', 'reviewerReminded']);
	});

	test('keeps the order of the steps when they happened at once', () => {
		const now = '2026-01-01T10:00:00+00:00';
		expect(
			labels({
				assignedAt: now,
				answeredAt: now,
				submittedAt: now,
				confirmedAt: now,
				thankedAt: now,
			}),
		).toEqual([
			'requestSent',
			'requestAccepted',
			'reviewSubmitted',
			'reviewCompleted',
			'reviewerThanked',
		]);
	});

	test('tells a refusal from an acceptance', () => {
		expect(
			labels({answeredAt: '2026-01-02T10:00:00+00:00', isDeclined: true}),
		).toEqual(['requestDeclined']);
	});
});
