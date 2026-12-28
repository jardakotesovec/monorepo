import {describe, expect, it} from 'vitest';
import {moveArticle, moveSection, toOrder} from './issueContents.js';

const sections = [
	{sectionId: 1, articles: [{submissionId: 11}, {submissionId: 12}]},
	{sectionId: 2, articles: [{submissionId: 21}]},
];
const order = (sections) =>
	toOrder(sections).sections.map(({sectionId, submissionIds}) => [
		sectionId,
		...submissionIds,
	]);

describe('issueContents', () => {
	it('moves a section with its articles', () => {
		expect(order(moveSection(sections, 2, -1))).toEqual([
			[2, 21],
			[1, 11, 12],
		]);
	});

	it('moves an article within its section', () => {
		expect(order(moveArticle(sections, 11, 1))).toEqual([
			[1, 12, 11],
			[2, 21],
		]);
	});

	it('leaves the first and the last one in their place', () => {
		expect(order(moveSection(sections, 1, -1))).toEqual(order(sections));
		expect(order(moveArticle(sections, 12, 1))).toEqual(order(sections));
	});

	it('does not change what it was given', () => {
		moveArticle(sections, 11, 1);
		expect(sections[0].articles[0].submissionId).toBe(11);
	});
});
