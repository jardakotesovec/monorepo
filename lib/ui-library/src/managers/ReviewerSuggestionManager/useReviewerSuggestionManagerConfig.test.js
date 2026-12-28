import {beforeAll, describe, expect, test, vi} from 'vitest';

/** The module reads the messages when it is loaded, so it comes after them. */
let config;

beforeAll(async () => {
	vi.stubGlobal('pkp', {localeKeys: {}});
	const {useReviewerSuggestionManagerConfig} = await import(
		'./useReviewerSuggestionManagerConfig'
	);
	config = useReviewerSuggestionManagerConfig();
});

describe('getItemActions', () => {
	const count = (outcome, can = {}) =>
		config.getItemActions({
			suggestion: {outcome},
			reviewRound: {
				id: 10,
				can: {assignReviewer: true, createReviewer: true, ...can},
			},
		}).length;
	const account = {id: 1, isReviewer: true, reviewRoundIds: [9]};

	test('offers to add somebody who does not review in this round', () => {
		expect(count({account})).toBe(1);
		expect(count({account: null})).toBe(1);
		expect(count({account: {...account, reviewRoundIds: [9, 10]}})).toBe(0);
	});

	test('offers only what the user may do', () => {
		expect(count({account}, {createReviewer: false})).toBe(1);
		expect(count({account: null}, {createReviewer: false})).toBe(0);
		expect(count({account}, {assignReviewer: false})).toBe(0);
	});

	test('offers nothing to authors, who do not learn what came of it', () => {
		expect(count(null, {assignReviewer: false, createReviewer: false})).toBe(0);
	});
});
