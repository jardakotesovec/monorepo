import {describe, expect, test} from 'vitest';
import {findTerms, toItem} from './vocabularyTerms.js';

const linguistics = {name: 'Linguistics', identifier: 'CF', source: 'thema'};

describe('findTerms', () => {
	test('looks into the names and the identifiers', () => {
		const terms = [linguistics, 'Lichens'];

		expect(findTerms(terms, 'li').map(({label}) => label)).toEqual([
			'Linguistics',
			'Lichens',
		]);
		expect(findTerms(terms, 'cf')).toEqual([toItem(linguistics)]);
	});

	test('leaves out the text itself, unless a vocabulary has more about it', () => {
		expect(findTerms(['Lichens'], 'Lichens')).toEqual([]);
		expect(findTerms([linguistics], 'Linguistics')).toEqual([
			toItem(linguistics),
		]);
	});
});
