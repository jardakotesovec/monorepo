<template>
	<PkpForm
		v-if="builtFormStore.isReady"
		v-bind="builtFormStore.form"
		:start-at="startAt"
		@set="builtFormStore.set"
		@success="onSuccess"
		@draft-saved="setInitialState"
		@cancel="(id, values) => emit('cancel', values)"
	/>
	<div v-else class="p-8">
		<Spinner />
		<span class="-screenReader">{{ t('common.loading') }}</span>
	</div>
</template>

<script setup>
import {computed, nextTick, toRef, watch} from 'vue';
import PkpForm from '@/components/Form/Form.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useBuiltFormStore} from './builtFormStore.js';

const props = defineProps({
	/** The name of the form, unique on the page */
	id: {type: String, required: true},
	/** Fills the form: `(form) => {}`, where `form` has the functions of useForm(). May be async. */
	build: {type: Function, required: true},
	/** What the form is about, e.g. `{contributor}`, for plugins that extend it */
	context: {type: Object, default: () => ({})},
	/** In a side panel: ask before it is closed with changes that were not saved. */
	warnOnClose: {type: Boolean, default: false},
	/** The id of the group to scroll to when the form is there */
	startAt: {type: String, default: undefined},
});

const emit = defineEmits([
	/** With what was saved, as the API gives it, and the `meta` of the answer */
	'success',
	/** With the values, if the form has a `cancelButton` */
	'cancel',
	/** Whether there are changes that were not saved */
	'changed',
]);

const {t} = useLocalize();
const builtFormStore = useBuiltFormStore(props, props.id);

const {hasStateChanged, setInitialState} = useFormChanged(
	toRef(builtFormStore, 'form'),
	[],
	{warnOnClose: props.warnOnClose},
);
watch(() => builtFormStore.isReady, setInitialState, {flush: 'sync'});

const isChanged = computed(() => builtFormStore.isReady && hasStateChanged());
watch(isChanged, (value) => emit('changed', value));

async function onSuccess(saved, meta) {
	// Whoever hears of it may leave the page, or take the form away before the watcher above runs.
	setInitialState();
	emit('changed', false);
	emit('success', saved, meta);
	// The form takes over what the API made of the values.
	await nextTick();
	setInitialState();
}
</script>
