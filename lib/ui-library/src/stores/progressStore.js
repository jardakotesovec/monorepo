import {defineStore} from 'pinia';
import {ref, computed} from 'vue';

export const useProgressStore = defineStore('progress', () => {
	/**
	 * Background spinner currently used on workflow page
	 * Detects all fetch activity on current screen
	 * */
	const screenFetchesInProgress = ref({});
	const screensInProgress = computed(() => {
		const screens = [];
		Object.keys(screenFetchesInProgress.value).forEach((key) => {
			if (screenFetchesInProgress.value[key] > 0) {
				screens.push(key);
			}
		});

		return screens;
	});

	function fetchStarted(screenName = 'base') {
		screenFetchesInProgress.value[screenName] =
			(screenFetchesInProgress.value[screenName] ?? 0) + 1;
	}

	function fetchFinished(screenName = 'base') {
		screenFetchesInProgress.value[screenName]--;
	}

	/**
	 * Fullscreen spinner
	 */

	const fullScreenSpinners = ref(0);
	/** Until the last of those who started it has stopped it */
	const isFullScreenSpinner = computed(() => fullScreenSpinners.value > 0);
	function startFullScreenSpinner() {
		fullScreenSpinners.value++;
	}
	function stopFullScreenSpinner() {
		fullScreenSpinners.value = Math.max(0, fullScreenSpinners.value - 1);
	}

	/** Nobody can work with the page until this is done, e.g. until a list is loaded again. */
	async function block(work) {
		startFullScreenSpinner();
		try {
			return await work();
		} finally {
			stopFullScreenSpinner();
		}
	}

	return {
		fetchStarted,
		fetchFinished,
		screensInProgress,

		/**
		 * Full Screen spinner
		 */
		isFullScreenSpinner,
		startFullScreenSpinner,
		stopFullScreenSpinner,
		block,
	};
});
