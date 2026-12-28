import {afterEach, beforeEach, expect, test, vi} from 'vitest';
import {createPinia} from 'pinia';
import {loadPlugins} from './loadPlugins.js';

vi.mock('./modules.js', () => ({
	modules: {vue: {}},
	components: {PkpIcon: {}},
}));

const plugin = (name) => ({
	name,
	title: `Plugin ${name}`,
	scripts: [`/${name}.js`],
	styles: [],
	messages: {[`plugins.${name}`]: name},
});

beforeEach(() => {
	vi.stubGlobal('window', {pkp: {localeKeys: {'common.save': 'Save'}}});
	vi.spyOn(console, 'error').mockImplementation(() => {});
});
afterEach(() => vi.unstubAllGlobals());

test('without plugins nothing is loaded', async () => {
	expect(await loadPlugins([], {})).toEqual({registry: null, failed: []});
	expect(window.pkp.registry).toBeUndefined();
});

test('scripts find the registry and their messages, and one that fails stops no other', async () => {
	const seen = [];
	const {registry, failed} = await loadPlugins(
		[plugin('a'), plugin('broken'), plugin('b')],
		{
			pinia: createPinia(),
			basePath: '/plugins',
			importScript: async (url) => {
				if (url === '/broken.js') {
					throw new Error('syntax');
				}
				seen.push([url, Boolean(window.pkp.registry.getComponent('PkpIcon'))]);
			},
		},
	);

	expect(seen).toEqual([
		['/a.js', true],
		['/b.js', true],
	]);
	expect(failed).toEqual(['Plugin broken']);
	expect(window.pkp.registry).toBe(registry);
	expect(window.pkp.localeKeys).toMatchObject({
		'common.save': 'Save',
		'plugins.b': 'b',
	});
});
