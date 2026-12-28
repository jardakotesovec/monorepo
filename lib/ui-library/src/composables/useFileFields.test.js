import {beforeAll, expect, test, vi} from 'vitest';
import {useFileFields} from './useFileFields.js';

const genre = (id, values = {}) => ({
	id,
	name: {en: `Genre ${id}`},
	isEnabled: true,
	isDependent: false,
	...values,
});

vi.mock('@/utils/loadData.js', () => ({
	loadData: async () => [
		genre(1),
		genre(2, {isEnabled: false}),
		genre(3, {isDependent: true}),
	],
}));

beforeAll(() => {
	vi.stubGlobal('pkp', {
		localeKeys: {},
		context: {
			currentLocale: 'en',
		},
	});
});

async function getOffered(options) {
	const addFieldSelect = vi.fn();
	await useFileFields().addGenreField({addFieldSelect}, options);
	return addFieldSelect.mock.calls[0][1].options.map(({value}) => value);
}

test('only the genres in use that fit are offered', async () => {
	expect(await getOffered()).toEqual([1]);
	expect(await getOffered({isDependent: true})).toEqual([3]);
	expect(
		await getOffered({file: {genreId: 2}}),
		'the present one stays',
	).toEqual([1, 2]);
});
