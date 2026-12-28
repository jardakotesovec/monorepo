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
