import {describe, expect, it} from 'vitest';
import {getCitationStyleOptions} from './citationStyles.js';

describe('citationStyles', () => {
	it('offers the styles of the journal that the editor can write', () => {
		expect(getCitationStyleOptions(['turabian', 'apa', 'ieee'], 'apa')).toEqual(
			[
				{value: 'ieee', label: 'IEEE'},
				{value: 'apa', label: 'APA'},
			],
		);
	});

	it('keeps the style of the document', () => {
		expect(getCitationStyleOptions(['ieee'], 'nlm-citation-sequence')).toEqual([
			{value: 'ieee', label: 'IEEE'},
			{value: 'nlm-citation-sequence', label: 'Vancouver', disabled: true},
		]);
	});
});
