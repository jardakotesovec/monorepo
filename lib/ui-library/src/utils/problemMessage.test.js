import {expect, test} from 'vitest';
import {getProblemMessage} from './problemMessage';

test('the field says more than the problem as a whole', () => {
	const detail = 'The given data was invalid.';
	expect(getProblemMessage({detail, errors: {file: ['Too large.']}})).toBe(
		'Too large.',
	);
	expect(getProblemMessage({title: 'Conflict', detail})).toBe(detail);
	expect(getProblemMessage(null)).toBeUndefined();
});
