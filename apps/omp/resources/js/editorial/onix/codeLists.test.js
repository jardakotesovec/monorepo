import {expect, it, vi} from 'vitest';
import {nameOf, toOptions} from './codeLists.js';

vi.mock('@/utils/i18n', () => ({
	t: (key) => (key === 'common.none' ? 'None' : ' (Discontinued)'),
}));
vi.mock('@/utils/loadData.js', () => ({loadData: vi.fn()}));

const countries = [
	{code: 'YU', name: 'Jugoslavia', isDiscontinued: true},
	{code: 'CA', name: 'Canada', isDiscontinued: false},
	{code: 'AX', name: 'Åland Islands', isDiscontinued: false},
];

it('sorts the options by the alphabet, with the discontinued ones at the end', () => {
	expect(toOptions(countries)).toEqual([
		{value: 'AX', label: 'Åland Islands (AX)'},
		{value: 'CA', label: 'Canada (CA)'},
		{value: 'YU', label: 'Jugoslavia (Discontinued)'},
	]);
	expect(toOptions(countries, {isOptional: true})[0]).toEqual({
		value: null,
		label: 'None',
	});
});

it('names a code, also one that is on no list', () => {
	expect(nameOf(countries, 'CA')).toBe('Canada (CA)');
	expect(nameOf(countries, 'XX')).toBe('XX');
	expect(nameOf(countries, null)).toBe('');
});
