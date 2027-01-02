import {describe, expect, test} from 'vitest';
import {hasSectionChoice} from './wizardForms.js';

const sectionsOf = (...ids) => ids.map((id) => ({id}));

describe('the question about the section', () => {
	test('is asked if there is a choice', () => {
		const isAsked = (ids, isSectionRequired) =>
			hasSectionChoice({sections: sectionsOf(...ids), isSectionRequired});

		expect(isAsked([1, 2], true)).toBe(true);
		expect(isAsked([1], true)).toBe(false);
		expect(isAsked([1], false)).toBe(true);
		expect(isAsked([], false)).toBe(false);
	});

	test('is asked again when the section of a draft was closed', () => {
		const isAsked = (ids, isSectionRequired) =>
			hasSectionChoice({sections: sectionsOf(...ids), isSectionRequired}, 9);

		expect(isAsked([1], true)).toBe(true);
		expect(isAsked([9], true)).toBe(false);
		// It can be in none.
		expect(isAsked([], false)).toBe(true);
		expect(isAsked([], true)).toBe(false);
	});
});
