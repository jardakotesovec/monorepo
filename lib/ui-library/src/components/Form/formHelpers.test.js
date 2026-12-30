import {describe, expect, test} from 'vitest';
import {
	changeField,
	errorsAfterChange,
	firstMessage,
	getErrorNames,
	getNextError,
	setMessages,
	shouldShowGroup,
	sortErrors,
	toRequestValues,
	validateForm,
} from './formHelpers';

const locales = [{key: 'en'}, {key: 'fr_CA'}];

test('shouldShowGroup hides what depends on a hidden field', () => {
	const isShown = (enabled, method) =>
		shouldShowGroup({showWhen: ['method', 'manual']}, [
			{name: 'enabled', value: enabled},
			{name: 'method', value: method, showWhen: 'enabled'},
		]);

	expect(isShown(true, 'manual')).toBe(true);
	expect(isShown(true, 'other')).toBe(false);
	expect(isShown(false, 'manual')).toBe(false);
});

describe('errorsAfterChange', () => {
	const errors = {title: {en: ['a'], fr_CA: ['b']}, email: ['c'], url: ['d']};

	test('forgets those of the field that changed, in its language', () => {
		expect(errorsAfterChange(errors, 'title', 'en', [])).toEqual({
			...errors,
			title: {fr_CA: ['b']},
		});
		expect(errorsAfterChange(errors, 'email', undefined, [])).toEqual({
			title: errors.title,
			url: ['d'],
		});
	});

	test('forgets that a field is empty when it need not be filled in any more', () => {
		const fields = [
			{name: 'type', value: 'anonymous'},
			{name: 'email', value: '', isRequired: ['type', ['person']]},
			{name: 'url', value: 'nonsense', isRequired: ['type', ['person']]},
		];

		expect(errorsAfterChange(errors, 'type', undefined, fields)).toEqual({
			title: errors.title,
			url: ['d'],
		});
	});
});

test('sortErrors leaves a message with the row that it is about', () => {
	const errors = {'grants.1.grantDoi': ['Not a DOI']};

	expect(
		sortErrors({errors}, [{name: 'grants', component: 'field-funder-grants'}])
			.errors,
	).toEqual({grants: {1: {grantDoi: ['Not a DOI']}}});
});

test('sortErrors gives what is wrong with a file to its field', () => {
	const errors = {
		'image.uploadId': ['Damaged'],
		'coverImage.en.uploadId': ['Too large'],
	};

	expect(
		sortErrors({errors}, [{name: 'image'}, {name: 'coverImage'}]).errors,
	).toEqual({image: ['Damaged'], coverImage: {en: ['Too large']}});
});

test('firstMessage finds the message in a table', () => {
	expect(firstMessage({1: {name: {en: ['Required']}}})).toBe('Required');
	expect(firstMessage(['One', 'Two'])).toBe('One');
	expect(firstMessage([])).toBeUndefined();
});

describe('toRequestValues', () => {
	test('leaves out inert fields and keeps empty lists', () => {
		const fields = [
			{name: 'a', value: []},
			{name: 'b', value: 'x', isInert: true},
			{name: 'c', value: false},
		];

		expect(toRequestValues(fields, locales)).toEqual({a: [], c: false});
	});

	test('sends only the languages of the form', () => {
		const value = {en: 'Title', fr_CA: '', de: 'Titel'};

		expect(
			toRequestValues([{name: 'title', isMultilingual: true, value}], locales),
		).toEqual({title: {en: 'Title', fr_CA: ''}});
	});

	test('sends uploads, not the description of the present file', () => {
		const field = (value) => [
			{name: 'image', component: 'field-upload-image', value},
		];

		expect(toRequestValues(field({uploadId: 5, altText: 'Me'}))).toEqual({
			image: {uploadId: 5, altText: 'Me'},
		});
		expect(
			toRequestValues(field({name: 'a.png', url: '/a.png', altText: 'New'})),
		).toEqual({image: {altText: 'New'}});
		expect(toRequestValues(field(null))).toEqual({image: null});
	});

	test('sends nothing for a file that stays', () => {
		const value = {name: 'style.css', url: '/style.css', altText: null};

		expect(
			JSON.stringify(
				toRequestValues([
					{name: 'styleSheet', component: 'field-upload', value},
				]),
			),
		).toBe('{}');
	});
});

test('sortErrors gives errors to their fields and keeps the others', () => {
	const problem = {
		errors: {'title.en': ['Missing'], editors: ['Unknown person']},
	};

	expect(sortErrors(problem, [{name: 'title'}])).toEqual({
		errors: {title: {en: ['Missing']}},
		others: ['Unknown person'],
	});
});

test('sortErrors gives errors within a list to the field with the list', () => {
	const errors = {
		'options.0.en': ['Missing'],
		'options.2.en': ['Missing', 'Too long'],
		'ids.1': ['Unknown'],
	};

	expect(
		sortErrors({errors}, [{name: 'options'}, {name: 'ids'}]).errors,
	).toEqual({options: ['Missing', 'Too long'], ids: ['Unknown']});
});

describe('validateForm', () => {
	const validate = (field, ...others) =>
		validateForm(
			[
				{name: 'affiliations', groupId: 'default', value: [], ...field},
				...others,
			],
			[{id: 'default'}],
			'en',
		);

	test('a field that is not finished keeps the form from being saved', () => {
		expect(validate({unfinished: 'Add it first.'})).toEqual({
			affiliations: ['Add it first.'],
		});
		expect(validate({unfinished: null})).toEqual({});
		expect(
			validate({unfinished: 'Add it first.', showWhen: ['type', 'person']}),
		).toEqual({});
	});

	test('what is required has to be there in the first language', () => {
		const message = [expect.any(String)];

		expect(validate({isRequired: true})).toEqual({affiliations: message});
		expect(validate({isRequired: true, value: 0})).toEqual({});
		expect(
			validate({isRequired: true, isMultilingual: true, value: {fr_CA: 'a'}}),
		).toEqual({affiliations: {en: message}});
		expect(
			validate(
				{isRequired: ['type', ['person']]},
				{name: 'type', groupId: 'default', value: 'anonymous'},
			),
		).toEqual({});
	});
});

test('what is being edited stays as it is until the form was saved', () => {
	const category = {title: {en: 'Dunes', fr_CA: 'Dunes'}};
	const fields = changeField(
		[{name: 'title', isMultilingual: true, value: category.title}],
		'title',
		'value',
		'Beaches',
		'en',
	);

	expect(fields[0].value).toEqual({en: 'Beaches', fr_CA: 'Dunes'});
	expect(category.title).toEqual({en: 'Dunes', fr_CA: 'Dunes'});
});

test('"Jump to next error" goes through the errors in the order of the fields', () => {
	const errors = {path: ['a'], name: ['b'], other: ['c'], country: ['d']};
	const fields = ['name', 'country', 'path'].map((name) => ({name}));
	const names = getErrorNames(errors, fields);

	expect(names).toEqual(['name', 'country', 'path', 'other']);
	expect(getNextError(names, null)).toBe('name');
	expect(getNextError(names, 'path')).toBe('other');
	expect(getNextError(names, 'other')).toBe('name');
});

describe('setMessages', () => {
	test('leaves nothing of a field when its last message goes', () => {
		const errors = {logo: {en: ['Missing'], fr_CA: ['Manque']}};
		setMessages(errors, 'logo', [], 'en');
		expect(errors).toEqual({logo: {fr_CA: ['Manque']}});
		setMessages(errors, 'logo', [], 'en');
		expect(errors).toEqual({logo: {fr_CA: ['Manque']}});
		setMessages(errors, 'logo', [], 'fr_CA');
		expect(errors).toEqual({});
	});

	test('sets those of one language or of the field', () => {
		const errors = {};
		setMessages(errors, 'logo', ['Missing'], 'en');
		setMessages(errors, 'styleSheet', ['Refused']);
		expect(errors).toEqual({logo: {en: ['Missing']}, styleSheet: ['Refused']});
	});
});
