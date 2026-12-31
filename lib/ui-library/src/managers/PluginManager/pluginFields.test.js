import {describe, expect, test} from 'vitest';
import {toFormField, toFormValues, toSettings} from './pluginFields';

const setting = (name, type, more = {}) => ({
	name,
	type,
	label: name,
	description: null,
	options: [],
	isLocalized: false,
	isRequired: false,
	isReadOnly: false,
	isSecret: false,
	hasValue: false,
	...more,
});
const options = [{value: 'a', label: 'A'}];

describe('fields for the settings of a plugin', () => {
	test.each([
		[setting('greeting', 'string'), 'field-text'],
		[setting('style', 'string', {options}), 'field-select'],
		[setting('state', 'enum', {options}), 'field-select'],
		[setting('header', 'string', {options, hasDefault: true}), 'field-options'],
		[setting('about', 'html'), 'field-rich-textarea'],
		[setting('count', 'integer'), 'field-text'],
		[setting('show', 'boolean'), 'field-options'],
		[setting('from', 'date'), 'field-date'],
		[setting('parts', 'list', {options}), 'field-options'],
		[setting('hosts', 'list'), 'field-textarea'],
		[setting('intro', 'string', {input: 'multiline'}), 'field-textarea'],
		[setting('ink', 'string', {input: 'color'}), 'field-color'],
	])('$name', (description, component) => {
		expect(toFormField(description).component).toBe(component);
	});

	test('a setting can depend on another one', () => {
		const onlyIf = {name: 'show', value: true};

		expect(toFormField(setting('size', 'string', {onlyIf})).showWhen).toEqual([
			'show',
			true,
		]);
		expect(toFormField(setting('size', 'string'))).not.toHaveProperty(
			'showWhen',
		);
	});

	test('the name of what is switched on or off stands there once', () => {
		expect(toFormField(setting('show', 'boolean'))).toMatchObject({
			label: '',
			options: [{value: true, label: 'show'}],
		});
		expect(
			toFormField(setting('show', 'boolean', {heading: 'Summary'})),
		).toMatchObject({
			label: 'Summary',
			options: [{value: true, label: 'show'}],
		});
	});

	test('an object has no field', () => {
		expect(toFormField(setting('cache', 'object'))).toBeNull();
	});

	test('a stored secret does not have to be entered again', () => {
		const secret = {isSecret: true, isRequired: true};

		expect(toFormField(setting('key', 'string', secret)).isRequired).toBe(true);
		expect(
			toFormField(setting('key', 'string', {...secret, hasValue: true}))
				.isRequired,
		).toBe(false);
	});
});

describe('values of the settings of a plugin', () => {
	const settings = [
		setting('greeting', 'string', {isLocalized: true}),
		setting('count', 'integer'),
		setting('hosts', 'list'),
		setting('key', 'string', {isSecret: true}),
		setting('note', 'string'),
	];

	test('go into the fields', () => {
		expect(
			toFormValues(settings, {
				greeting: {en: 'Hello'},
				count: 3,
				hosts: ['a.org', 'b.org'],
				note: null,
			}),
		).toEqual({
			greeting: {en: 'Hello'},
			count: 3,
			hosts: 'a.org\nb.org',
			note: null,
		});
	});

	test('go back to the API', () => {
		expect(
			toSettings(settings, {
				greeting: {en: 'Hello'},
				count: '12',
				hosts: 'a.org\n\nb.org ',
				key: '',
				note: '',
			}),
		).toEqual({
			greeting: {en: 'Hello'},
			count: 12,
			hosts: ['a.org', 'b.org'],
			note: null,
		});
		expect(toSettings(settings, {count: '', key: 'new'})).toEqual({
			count: null,
			key: 'new',
		});
	});

	test('what an open list has from elsewhere stays', () => {
		const list = {options, isOrdered: true, isOpen: true};
		const stored = {blocks: ['gone', 'a']};

		expect(
			toSettings([setting('blocks', 'list', list)], {blocks: ['a']}, stored),
		).toEqual({blocks: ['a', 'gone']});
		expect(
			toSettings(
				[setting('blocks', 'list', {...list, isOpen: false})],
				{blocks: ['a']},
				stored,
			),
		).toEqual({blocks: ['a']});
	});
});
