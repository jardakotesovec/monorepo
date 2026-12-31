import {expect, test} from 'vitest';
import {describeValue} from './reviewValues.js';

const draft = {
	publication: {
		coverage: {en: 'Moss'},
		funderRole: {en: 'None'},
		choice: 'none',
		link: null,
	},
};

test('values of the application and texts of plugins are described', () => {
	expect(describeValue('coverage', 'en', draft)).toMatchObject({
		name: 'coverage',
		lines: ['Moss'],
	});
	const own = {name: 'funderRole', label: 'Role', isMultilingual: true};
	expect(describeValue(own, 'en', draft)).toMatchObject({
		name: 'funderRole',
		label: 'Role',
		lines: ['None'],
	});
	expect(describeValue(own, 'fr_CA', draft).lines).toEqual([]);
});

test('a choice, and nothing at all', () => {
	const options = [
		{value: 'none', label: 'No data'},
		{value: 'open', label: 'Open'},
	];
	const describe = (field) => describeValue({label: '', ...field}, 'en', draft);

	expect(describe({name: 'choice', options}).lines).toEqual(['No data']);
	expect(describe({name: 'link'}).lines).toEqual([]);
});

test('a field that says itself what is read again', () => {
	const review = ({publication}) => ({html: `<b>${publication.choice}</b>`});

	expect(
		describeValue({name: 'choice', label: 'Data', review}, 'en', draft),
	).toMatchObject({label: 'Data', html: '<b>none</b>'});
});

test('an answer that was written instead of chosen', () => {
	const publication = {licenseUrl: 'https://example.org/license'};
	const options = [
		{value: 'https://example.org/by', label: 'Attribution'},
		{value: 'other', label: 'Other', isInput: true},
	];
	const describe = (own) =>
		describeValue({name: 'licenseUrl', label: '', options}, 'en', {
			publication: {...publication, ...own},
		}).lines;

	expect(describe({})).toEqual(['https://example.org/license']);
	expect(describe({licenseUrl: 'https://example.org/by'})).toEqual([
		'Attribution',
	]);
	expect(describe({licenseUrl: null})).toEqual([]);
});
