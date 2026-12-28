import {DateTime} from 'luxon';
import {describe, expect, test} from 'vitest';
import {formatDateWithPhpFormat} from './dateUtils';

const morning = DateTime.fromISO('2026-10-05T04:08:00');

describe('dates in a format of PHP', () => {
	test.each([
		['h:i A', 'en', '04:08 AM'],
		['g:ia', 'en', '4:08am'],
		['g:ia', 'fr_CA', '4:08am'],
		['jS M Y', 'en', '5th Oct 2026'],
		['j F Y', 'fr_CA', '5 octobre 2026'],
		['jS F Y', 'fr_CA', '5 octobre 2026'],
		['\\A\\t H:i', 'en', 'At 04:08'],
	])('%s in %s', (format, locale, expected) => {
		expect(formatDateWithPhpFormat(morning, format, locale)).toBe(expected);
	});

	test('the endings of ordinal numbers', () => {
		const endings = [1, 2, 3, 4, 11, 12, 13, 21, 22, 23, 31].map((day) =>
			formatDateWithPhpFormat(morning.set({day}), 'S'),
		);

		expect(endings).toEqual('st nd rd th th th th st nd rd st'.split(' '));
	});
});
