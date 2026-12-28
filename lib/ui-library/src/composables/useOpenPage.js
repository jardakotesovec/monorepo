import {computed} from 'vue';
import {useRoute, useRouter} from 'vue-router';

/**
 * The route of the page that is open. While the first page is loading, the
 * router knows none yet, so it is that of the address.
 */
export function useOpenPage() {
	const route = useRoute();
	const router = useRouter();

	return computed(() =>
		route.matched.length
			? route
			: router.resolve(router.options.history.location),
	);
}
