import {describe, expect, test} from 'vitest';
import {followChange, getChoices, getOptions} from './dateFormats';

const formats = {
	dateFormatLong: 'j F Y',
	dateFormatShort: 'Y-m-d',
	timeFormat: 'H:i',
	datetimeFormatLong: 'j F Y - H:i',
	datetimeFormatShort: 'Y-m-d H:i',
};

describe('date formats', () => {
	test('date and time offer the combination of the others', () => {
		const choices = getChoices(formats);

		expect(choices.datetimeFormatLong).toEqual(['j F Y - H:i']);
		expect(choices.datetimeFormatShort).toEqual(['Y-m-d H:i']);
		expect(choices.timeFormat).toContain('g:ia');
	});

	test('date and time follow a change of the time', () => {
		const changed = {...formats, timeFormat: 'g:ia'};

		expect(followChange(changed, formats)).toEqual({
			...changed,
			datetimeFormatLong: 'j F Y - g:ia',
			datetimeFormatShort: 'Y-m-d g:ia',
		});
	});

	test('a format of its own stays', () => {
		const before = {...formats, datetimeFormatShort: 'd/m H:i'};
		const changed = {...before, dateFormatShort: 'd.m.Y'};

		expect(followChange(changed, before)).toEqual(changed);
	});

	test('an empty format counts as the usual one', () => {
		const changed = {...formats, dateFormatShort: ''};
		const usual = {...formats, dateFormatShort: 'd.m.Y'};

		expect(getChoices(changed, usual).datetimeFormatShort).toEqual([
			'd.m.Y H:i',
		]);
		expect(followChange(changed, formats, usual)).toEqual({
			...changed,
			datetimeFormatShort: 'd.m.Y H:i',
		});
	});

	test('options show what a format looks like', () => {
		const options = getOptions(['Y'], 'en', 'Custom');

		expect(options).toEqual([
			{value: 'Y', label: String(new Date().getFullYear())},
			{value: '', isInput: true, label: 'Custom'},
		]);
	});
});
