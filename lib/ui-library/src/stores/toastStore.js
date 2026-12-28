import {ref} from 'vue';
import {defineStore} from 'pinia';

/** The messages that are shown for some seconds, see useNotify() */
export const useToastStore = defineStore('toasts', () => {
	const toasts = ref([]);
	let lastKey = 0;

	/** @param {string} type - `success`, `warning` or `notice` */
	function add(message, type) {
		toasts.value.push({key: ++lastKey, message, type});
	}

	function dismiss(key) {
		toasts.value = toasts.value.filter((toast) => toast.key !== key);
	}

	return {toasts, add, dismiss};
});
