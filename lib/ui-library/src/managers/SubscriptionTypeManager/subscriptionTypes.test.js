import {describe, expect, test, vi} from 'vitest';
import {
	getDurationLabel,
	getFormatOptions,
	getMonthsLabel,
} from './subscriptionTypes.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key.split('.').pop()}));

describe('getDurationLabel', () => {
	test.each([
		[null, 'nonExpiring'],
		[1, '1 month'],
		[18, '1 year 6 months'],
		[25, '2 years 1 month'],
		[12, '1 year'],
		[36, '3 years'],
	])('%s', (months, label) => {
		expect(getDurationLabel(months)).toBe(label);
	});
});

test('a setting counts in months', () => {
	expect([1, 18].map(getMonthsLabel)).toEqual(['1 month', '18 months']);
});

test('every format has a name', () => {
	expect(getFormatOptions().map(({label}) => label)).toEqual([
		'online',
		'print',
		'printOnline',
	]);
});
