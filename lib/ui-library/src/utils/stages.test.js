import {afterEach, expect, test, vi} from 'vitest';
import {hasReviews} from './stages.js';

afterEach(() => vi.unstubAllGlobals());

test('a preprint server has no reviews', () => {
	expect(hasReviews()).toBe(true);

	const stages = [{stage: 'production', label: 'Production', isReview: false}];
	vi.stubGlobal('pkp', {site: {stages}});

	expect(hasReviews()).toBe(false);
});
