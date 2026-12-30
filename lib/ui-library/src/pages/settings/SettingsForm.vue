<template>
	<PkpForm
		v-if="settingsFormStore.isReady"
		v-bind="settingsFormStore.form"
		@set="settingsFormStore.set"
		@success="onSuccess"
	/>
	<Spinner v-else />
</template>

<script setup>
import {nextTick, toRef, watch} from 'vue';
import PkpForm from '@/components/Form/Form.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLeaveGuard} from '@/composables/useLeaveGuard';
import {useSettingsFormStore} from './settingsFormStore.js';

const props = defineProps({
	/** The name of the form, unique on the page */
	id: {type: String, required: true},
	/** The settings in the API that the form is for: `settings/{group}` */
	group: {type: String, default: null},
	/** Instead of the group: the address in the API, below the context or the site */
	path: {type: String, default: null},
	/**
	 * Adds the fields: `(form, settings) => {}`, where `form` has the functions of
	 * useForm(). May be async, when options have to be loaded first. The values
	 * come from the settings of the same name; what the function returns,
	 * `{field: value}`, goes before them.
	 */
	addFields: {type: Function, required: true},
	/** For what the API takes in another way than the fields have it, see useForm() */
	toRequest: {type: Function, default: undefined},
	/** The id of another form on which the options of this one depend. Loads again after it was saved. */
	dependsOn: {type: String, default: null},
	/** Asks before the page is left with changes that were not saved. */
	asksBeforeLeaving: {type: Boolean, default: false},
});

const settingsFormStore = useSettingsFormStore(props, props.id);

const {hasStateChanged, setInitialState} = useFormChanged(
	toRef(settingsFormStore, 'form'),
);
watch(() => settingsFormStore.loadCount, setInitialState, {flush: 'sync'});
if (props.asksBeforeLeaving) {
	useLeaveGuard(() => settingsFormStore.isReady && hasStateChanged());
}

async function onSuccess() {
	settingsFormStore.onSaved();
	// The form takes over what the API made of the values.
	await nextTick();
	setInitialState();
}
</script>
