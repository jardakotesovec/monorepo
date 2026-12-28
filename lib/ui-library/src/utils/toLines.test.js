import {expect, test} from 'vitest';
import {toLines} from './toLines';

test('lines without spaces around them and without empty ones', () => {
	expect(toLines(' 10.0.0.1\r\n\n10.0.0.2 - 10.0.0.4 \n')).toEqual([
		'10.0.0.1',
		'10.0.0.2 - 10.0.0.4',
	]);
	expect(toLines(null)).toEqual([]);
});
