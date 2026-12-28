import {describe, expect, test} from 'vitest';
import {toCompetingInterests} from './competingInterestsFields';

describe('toCompetingInterests', () => {
	test('has the text only if there are competing interests', () => {
		const text = '<p>We share an office.</p>';
		expect(
			toCompetingInterests({
				hasCompetingInterests: 'yes',
				competingInterests: text,
				other: 1,
			}),
		).toEqual({competingInterests: text, other: 1});
		expect(
			toCompetingInterests({
				hasCompetingInterests: 'no',
				competingInterests: text,
			}),
		).toEqual({competingInterests: null});
	});

	test('says nothing if it was not asked', () => {
		expect(toCompetingInterests({other: 1})).toEqual({other: 1});
		expect(
			toCompetingInterests({
				hasCompetingInterests: '',
				competingInterests: '',
				other: 1,
			}),
		).toEqual({other: 1});
	});
});
