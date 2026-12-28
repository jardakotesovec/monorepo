import {defineStore} from 'pinia';
import {shallowRef} from 'vue';

/** Which form was saved last. The options of some forms depend on what another one saves. */
export const useSavedFormsStore = defineStore('savedForms', () => {
	const lastSaved = shallowRef({id: null});

	/** @param {string} id - Of the form */
	function tellSaved(id) {
		lastSaved.value = {id};
	}

	return {lastSaved, tellSaved};
});
