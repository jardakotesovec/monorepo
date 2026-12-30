import {expect, test, vi} from 'vitest';
import {createMemoryHistory, createRouter} from 'vue-router';

test('the old address of the first page of a part leads there', async () => {
	vi.stubGlobal('pkp', {localeKeys: {}});
	const {workRoutes} = await import('./routes.js');
	const router = createRouter({
		history: createMemoryHistory(),
		routes: [{path: '/dois', component: {template: ''}}, ...workRoutes],
	});
	await router.push('/dois/index');

	expect(router.currentRoute.value.path).toBe('/dois');
});
