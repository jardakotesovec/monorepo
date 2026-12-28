import {expect, test, vi} from 'vitest';
import {reactive} from 'vue';
import {useRouteTab} from './useRouteTab';

const route = reactive({hash: '', query: {}});
vi.mock('vue-router', () => ({
	useRoute: () => route,
	useRouter: () => ({push: ({hash}) => (route.hash = hash)}),
}));

test('the tab within a tab is open again when the user comes back', () => {
	const {activeTab: outer} = useRouteTab('submission');
	const {activeTab: inner} = useRouteTab('general', {level: 1});

	inner.value = 'metadata';
	expect(route.hash).toBe('#/metadata');

	outer.value = 'review';
	expect(route.hash).toBe('#review');

	outer.value = 'submission';
	expect(route.hash).toBe('#submission/metadata');
	expect(inner.value).toBe('metadata');
});
