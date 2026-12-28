import {describe, expect, test} from 'vitest';
import {
	findCitations,
	getLookupProgress,
	getCitationLinks,
	toTypeOptions,
} from './citations';

describe('citations', () => {
	test('are found by words anywhere in them', () => {
		const citations = [
			{
				id: 12,
				rawCitation: 'Lima, A. Tides',
				authors: [{familyName: 'Lima'}],
				isStructured: false,
				processingStatus: 'failed',
			},
			{id: 13, rawCitation: 'Woods, Z. Dunes', authors: [], doi: '10.1/a'},
		];

		expect(findCitations(citations, '')).toHaveLength(2);
		expect(findCitations(citations, ' lima  tides ')).toEqual([citations[0]]);
		expect(findCitations(citations, '10.1/A')).toEqual([citations[1]]);
		// These are nowhere to be seen.
		expect(findCitations(citations, '13')).toEqual([]);
		expect(findCitations(citations, 'false')).toEqual([]);
		expect(findCitations(citations, 'failed')).toEqual([]);
	});

	test('link to what identifies them', () => {
		expect(
			getCitationLinks({doi: '10.1/a', handle: '20.1/b'}).map(({url}) => url),
		).toEqual(['https://doi.org/10.1/a', 'https://hdl.handle.net/20.1/b']);
	});

	test('have types in words', () => {
		expect(toTypeOptions(['journalArticle'])).toEqual([
			{value: 'journalArticle', label: 'Journal Article'},
		]);
	});
});

describe('getLookupProgress', () => {
	const withStates = (...states) =>
		states.map((processingStatus, id) => ({id, processingStatus}));

	test('is null when nothing was looked up', () => {
		expect(getLookupProgress([])).toBeNull();
		expect(
			getLookupProgress(withStates('notProcessed', 'identifiersExtracted')),
		).toBeNull();
	});

	test('is not finished before all have an answer', () => {
		expect(
			getLookupProgress(withStates('processed', 'crossref', 'notProcessed')),
		).toEqual({total: 2, processed: 1, failed: 0, isFinished: false});
	});

	test('counts those that failed as finished', () => {
		expect(getLookupProgress(withStates('processed', 'failed'))).toEqual({
			total: 2,
			processed: 1,
			failed: 1,
			isFinished: true,
		});
	});
});
