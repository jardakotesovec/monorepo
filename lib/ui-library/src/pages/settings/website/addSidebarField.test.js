import {beforeAll, describe, expect, test, vi} from 'vitest';
import {getSidebarOptions} from './addSidebarField.js';

beforeAll(() => {
	vi.stubGlobal('pkp', {
		localeKeys: {
			'manager.setup.layout.sidebar.invalidBlock': '{$name} is missing',
		},
	});
});

const blocks = [
	{key: 'browseblockplugin', title: 'Browse'},
	{key: 'informationblockplugin', title: 'Information & more'},
];

describe('getSidebarOptions', () => {
	test('the chosen blocks come first in their order', () => {
		expect(getSidebarOptions(blocks, ['informationblockplugin'])).toEqual([
			{value: 'informationblockplugin', label: 'Information &amp; more'},
			{value: 'browseblockplugin', label: 'Browse'},
		]);
	});

	test('a chosen block that is not there is shown, so that saving does not lose it', () => {
		expect(getSidebarOptions(blocks, ['gone'])[0]).toEqual({
			value: 'gone',
			label: 'gone is missing',
		});
	});
});
