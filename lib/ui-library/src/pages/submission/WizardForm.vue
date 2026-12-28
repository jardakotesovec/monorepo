<template>
	<PkpForm
		v-if="builtFormStore.isReady"
		v-bind="builtFormStore.form"
		class="wizardForm"
		@set="onSet"
	/>
	<Spinner v-else />
</template>

<script setup>
import {watch} from 'vue';
import {useBuiltFormStore} from '@/components/Form/builtFormStore.js';
import PkpForm from '@/components/Form/Form.vue';
import {toRequestValues} from '@/components/Form/formHelpers.js';
import Spinner from '@/components/Spinner/Spinner.vue';
import {getChanges, toFieldErrors} from './problems.js';

/**
 * A form without a button: it tells what was changed, and the page saves it.
 * Plugins extend it by its id, see BuiltForm.
 */
const props = defineProps({
	id: {type: String, required: true},
	/** `(form, context) => {}`, one of wizardForms.js */
	build: {type: Function, required: true},
	context: {type: Object, required: true},
	/** `{property, locale, message}`, also of others */
	problems: {type: Array, default: () => []},
});

const emit = defineEmits([
	/** With the new values by name, as the API takes them */
	'edited',
]);

const builtFormStore = useBuiltFormStore(props, props.id);

const getValues = () =>
	toRequestValues(
		builtFormStore.form.fields,
		builtFormStore.form.supportedFormLocales,
	);
let known = {};

watch(
	() => builtFormStore.isReady,
	(isReady) => {
		if (isReady) {
			known = getValues();
		}
	},
	{immediate: true, flush: 'sync'},
);
watch(
	[() => props.problems, () => builtFormStore.isReady],
	([problems, isReady]) => {
		if (isReady) {
			builtFormStore.form.errors = toFieldErrors(
				problems,
				builtFormStore.form.fields,
			);
		}
	},
	{immediate: true},
);

function onSet(id, values) {
	builtFormStore.set(id, values);
	const changes = getChanges(known, getValues());
	if (Object.keys(changes).length) {
		known = {...known, ...changes};
		emit('edited', changes);
	}
}
</script>

<style lang="less">
@import '../../styles/_import';

// The languages are chosen above the fields, without a frame of their own.
.wizardForm .pkpFormLocales {
	margin-top: -1rem;
	margin-bottom: 1rem;
	padding-inline-end: 0;
	border: none;

	.pkpFormLocales__locale--isPrimary {
		border: none;
	}
}

// Nothing to save here
.wizardForm .pkpFormPage__footer {
	display: none;
}
</style>
