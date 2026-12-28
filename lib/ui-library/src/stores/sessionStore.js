import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/**
 * The signed-in user in the journal that is open, as `GET me` answers it. The
 * administration belongs to no journal: `journal` is null there.
 *
 * Ask `can('manageIssues')` for actions that belong to the journal. What may be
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

	const journal = computed(() => user.value?.journal);
	/** To whom the page belongs, with its name, languages and date formats: the journal or the site. */
	const owner = computed(() => journal.value ?? user.value?.site);
	const journals = computed(() => user.value?.journals ?? []);

	return {user, journal, owner, journals, start, reload, can, hasRole};
});
