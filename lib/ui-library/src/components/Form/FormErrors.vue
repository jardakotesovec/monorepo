<template>
	<div class="pkpFormErrors">
		<Icon icon="Error" class="h-5 w-5" :inline="true" />
		{{ message }}
		<ul class="-screenReader">
			<li v-for="error in errorList" :key="error.name">
				<button @click.prevent="showError(error.name)">
					{{
						t('form.errorA11y', {
							fieldLabel: error.label,
							errorMessage: error.message,
						})
					}}
				</button>
			</li>
		</ul>
		<button
			class="pkpFormErrors__goTo"
			@click.prevent="showError(getNextError(names, shownName))"
		>
			{{ t('form.errorGoTo') }}
		</button>
	</div>
</template>

<script setup>
import {computed, ref} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import {firstMessage, getErrorNames, getNextError} from './formHelpers';

const props = defineProps({
	/** The messages, by the name of the field */
	errors: {type: Object, required: true},
	fields: {type: Array, required: true},
});
const emit = defineEmits([
	/** With the name of the field */
	'show-field',
	/** With the code of the language in which something is wrong */
	'show-locale',
]);
const {t} = useLocalize();

const names = computed(() => getErrorNames(props.errors, props.fields));

const message = computed(() =>
	names.value.length === 1
		? t('form.errorOne')
		: t('form.errorMany', {count: names.value.length}),
);

const errorList = computed(() =>
	names.value.map((name) => ({
		name,
		label: props.fields.find((field) => field.name === name)?.label || name,
		message: firstMessage(props.errors[name]),
	})),
);

/** The one that somebody went to last */
const shownName = ref(null);

function showError(name) {
	shownName.value = name;
	const error = props.errors[name];
	const field = props.fields.find((field) => field.name === name);
	if (field?.isMultilingual && error?.constructor === Object) {
		emit('show-locale', Object.keys(error)[0]);
	}
	emit('show-field', name);
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFormErrors {
	font-size: 0.9rem;
}

.pkpFormErrors__goTo {
	border: none;
	box-shadow: none;
	background: transparent;
	padding: 0;
	font-size: 0.9rem;
	font-weight: @bold;
	color: @no;
	cursor: pointer;

	&:hover,
	&:focus {
		text-decoration: underline;
		outline: 0;
	}
}
</style>
