import {beforeAll, expect, test, vi} from 'vitest';
import {createMemoryHistory, createRouter} from 'vue-router';

let router;

beforeAll(async () => {
	vi.stubGlobal('pkp', {localeKeys: {}});
	const {managementRoutes} = await import('./managementRoutes.js');
	router = createRouter({
		history: createMemoryHistory(),
		routes: managementRoutes.map((route) => ({
			...route,
			...(route.component && {component: {template: ''}}),
		})),
	});
});

test.each([
	['/management/importexport', '#importexport'],
	['/management/tools/importexport', '#importexport'],
	['/management/tools/permissions', '#permissions'],
	['/management/permissions', '#permissions'],
	['/management/importexport/plugin/NativeImportExportPlugin', '#importexport'],
])('the old address %s leads to the tools', async (address, hash) => {
	await router.push(`${address}?old=1`);

	expect(router.currentRoute.value).toMatchObject({name: 'tools', hash});
	expect(router.currentRoute.value.query).toEqual({});
});

test('the settings begin with those of the context', async () => {
	await router.push('/management/settings');

	expect(router.currentRoute.value.path).toBe('/management/settings/context');
});

test('a tool has its page', async () => {
	await router.push('/management/importexport/plugin/onix');

	expect(router.currentRoute.value.name).toBe('tool');
});
