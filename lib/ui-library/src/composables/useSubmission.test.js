import {describe, expect, test} from 'vitest';
import {isStageBefore} from '@/utils/stages';
import {useSubmission} from './useSubmission';

const {
	getExtendedStage,
	hasSubmissionPassedStage,
	hasNotSubmissionStartedStage,
	getLatestPublication,
} = useSubmission();

const submission = (values) => ({
	stage: 'submission',
	status: 'queued',
	isDraft: false,
	reviewRound: null,
	stages: [{stage: 'review', hasRounds: false}],
	...values,
});

describe('useSubmission', () => {
	test('stages have an order', () => {
		expect(isStageBefore('submission', 'review')).toBe(true);
		expect(isStageBefore('done', 'production')).toBe(false);
		expect(isStageBefore('review', 'review')).toBe(false);
	});

	test.each([
		[{isDraft: true}, 'incomplete'],
		[{}, 'submission'],
		[{stage: 'review'}, 'externalReview'],
		[{stage: 'review', status: 'declined'}, 'declined'],
		[{stage: 'review', status: 'scheduled'}, 'externalReview'],
		[{stage: 'submission', status: 'published'}, 'submission'],
		[{stage: 'copyediting'}, 'editing'],
		[{stage: 'copyediting', status: 'scheduled'}, 'productionScheduled'],
		[{stage: 'production'}, 'productionQueued'],
		[{stage: 'production', status: 'published'}, 'productionPublished'],
		[{stage: 'done'}, 'productionPublished'],
	])('%o is %s', (values, expected) => {
		expect(getExtendedStage(submission(values))).toBe(expected);
	});

	test('a submission that skipped the review has not started it', () => {
		const skipped = submission({stage: 'copyediting'});
		expect(hasSubmissionPassedStage(skipped, 'review')).toBe(true);
		expect(hasNotSubmissionStartedStage(skipped, 'review')).toBe(true);
		expect(hasNotSubmissionStartedStage(skipped, 'submission')).toBe(false);
		expect(hasNotSubmissionStartedStage(skipped, 'production')).toBe(true);
	});

	test('a review of which nothing is known has begun', () => {
		const inReview = submission({stage: 'review', reviewRound: null});
		expect(hasNotSubmissionStartedStage(inReview, 'review')).toBe(false);
	});

	test('the latest publication is the one made last', () => {
		const publications = [{id: 4}, {id: 9}, {id: 7}];
		expect(getLatestPublication({publications}).id).toBe(9);
	});
});
