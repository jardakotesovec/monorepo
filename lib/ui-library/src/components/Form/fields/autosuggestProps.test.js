import {describe, expect, it} from 'vitest';
import {splitText} from './autosuggestProps.js';

describe('splitText', () => {
	it('makes several options of a list that was pasted', () => {
		expect(splitText('moss, peat,, ', ',')).toEqual(['moss', 'peat']);
	});

	it('leaves the text as it is without a separator', () => {
		expect(splitText('moss, peat', '')).toEqual(['moss, peat']);
		expect(splitText('', '')).toEqual([]);
	});
});
