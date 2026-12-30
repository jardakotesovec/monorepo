import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/**
 * The signed-in user in the context that is open, a journal or a press, as `GET me`
 * answers it. The administration belongs to none: `context` is null there.
 *
 * Ask `can('manageIssues')` for actions that belong to the context. What may be
 * done with a single thing, e.g. a submission, is in its own `can`.
 */
export const useSessionStore = defineStore('session', () => {
	const user = ref(null);
	const permissions = computed(() => new Set(user.value?.permissions ?? []));

	function start(me) {
		user.value = me;
	}

	/** After a change of settings on which the menu or other pages depend. */
	async function reload() {
		const {data, fetch} = useFetch(useUrl('me').apiUrl);
		await fetch();
		if (data.value) {
			start(data.value.data);
		}
	}

	function can(permission) {
		return permissions.value.has(permission);
	}

	/** Only for what is about the role itself, such as the page to start on. */
	function hasRole(...roles) {
		return roles.some((role) => user.value?.roles.includes(role));
	}

	const context = computed(() => user.value?.context);
	/** To whom the page belongs, with its name, languages and date formats: the context or the site. */
	const owner = computed(() => context.value ?? user.value?.site);
	const contexts = computed(() => user.value?.contexts ?? []);

	return {user, context, owner, contexts, start, reload, can, hasRole};
});
