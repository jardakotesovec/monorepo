import {defineStore} from 'pinia';
import {reactive} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/** Reviewers and authors have lists of their own, apart from the one of the editors. */
const Paths = {
	editorial: 'submissionViews',
	reviewAssignments: 'me/reviewAssignmentViews',
	mySubmissions: 'me/submissionViews',
};

/** Not more often than this are the numbers counted again. */
const RELOAD_INTERVAL = 5000;

/**
 * The views of the three lists of submissions, `{view, label, count}`, for the
 * menu and for the lists themselves. They are loaded once, when somebody first
 * asks for them.
 */
export const useSubmissionViewsStore = defineStore('submissionViews', () => {
	const views = reactive({});
	/** The view of each list before the search, to go back there. */
	const lastView = reactive({});
	const loads = {};
	let timer = null;
	let lastReload = 0;

	async function fetchViews(list) {
		const {data, fetch} = useFetch(useUrl(Paths[list]).apiUrl);
		await fetch();
		if (data.value) {
			views[list] = data.value.data;
		}
	}

	/** Resolves when the views of the list are known. */
	function load(list) {
		return (loads[list] ??= fetchViews(list));
	}

	/** Counts again, because submissions may have changed. */
	function reload() {
		if (timer) {
			return;
		}
		timer = setTimeout(
			() => {
				timer = null;
				lastReload = Date.now();
				Object.keys(loads).forEach(fetchViews);
			},
			Math.max(0, lastReload + RELOAD_INTERVAL - Date.now()),
		);
	}

	return {views, lastView, load, reload};
});
