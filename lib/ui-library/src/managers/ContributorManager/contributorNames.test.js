import {describe, expect, test, vi} from 'vitest';
import {getNamesWithRoles, getShortNames} from './contributorNames';

vi.mock('@/utils/i18n', () => ({
	localize: (text) => text?.en ?? '',
	t: (key, params) =>
		({
			'submission.shortAuthor': `${params?.author} et al.`,
			'common.commaListSeparator': ', ',
			'common.semicolonListSeparator': '; ',
		})[key],
}));

const author = {name: {en: 'Author'}};
const woods = {
	type: 'person',
	name: 'Zita Woods',
	givenName: {en: 'Zita'},
	familyName: {en: 'Woods'},
	roles: [author, {name: {en: 'Translator'}}],
};
const lab = {type: 'organization', name: 'Tide Lab', roles: [author]};

describe('names of contributors', () => {
	test('are short with the family name of the first', () => {
		expect(getShortNames([])).toBe('');
		expect(getShortNames([woods])).toBe('Woods');
		expect(getShortNames([{...woods, familyName: {}}])).toBe('Zita');
		expect(getShortNames([lab, woods])).toBe('Tide Lab et al.');
	});

	test('are followed by their roles', () => {
		expect(getNamesWithRoles([woods, lab])).toBe(
			'Zita Woods (Author, Translator); Tide Lab (Author)',
		);
	});
});
