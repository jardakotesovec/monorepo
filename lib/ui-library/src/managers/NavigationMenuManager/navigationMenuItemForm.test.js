import {expect, test} from 'vitest';
import {onlyFieldsOfType, toContactContent} from './navigationMenuItemForm';

test('contacts are offered with their present value, if there is one', () => {
	const variables = [
		{name: 'contactEmail', description: 'Email'},
		{name: 'supportEmail', description: 'Support'},
	];

	expect(
		toContactContent({contactEmail: 'a@b.org', supportEmail: null}, variables),
	).toEqual([
		{
			key: 'contactEmail',
			value: '{$contactEmail}',
			description: 'Email ("a@b.org")',
		},
	]);
	expect(toContactContent({}, variables)).toEqual([]);
});

test('only what belongs to the type of the item is sent', () => {
	const title = {en: 'Our team'};
	const values = {
		title,
		path: 'team',
		content: {en: '<p>We</p>'},
		remoteUrl: {en: 'no address'},
		queryParams: {en: 'a=b'},
	};

	expect(onlyFieldsOfType({...values, type: 'custom'})).toEqual({
		type: 'custom',
		title,
		path: values.path,
		content: values.content,
	});
	expect(onlyFieldsOfType({...values, type: 'remoteUrl'})).toEqual({
		type: 'remoteUrl',
		title,
		remoteUrl: values.remoteUrl,
	});
	expect(onlyFieldsOfType({...values, type: 'about'})).toEqual({
		type: 'about',
		title,
		queryParams: values.queryParams,
	});
});

test('what was chosen for a type with choices is sent as its path', () => {
	const types = [
		{type: 'about', choices: []},
		{type: 'series', choices: [{value: '5', title: 'Robots'}]},
	];
	const values = {title: {}, path: 'team', choice: '5', queryParams: {}};

	expect(onlyFieldsOfType({...values, type: 'series'}, types)).toEqual({
		type: 'series',
		title: {},
		path: '5',
		queryParams: {},
	});
	expect(onlyFieldsOfType({...values, type: 'about'}, types)).toEqual({
		type: 'about',
		title: {},
		queryParams: {},
	});
});
