<template>
	<FieldFrame :field="shownField" is-group class="pkpFormField--options">
		<ol ref="list" class="space-y-2">
			<li
				v-for="(text, index) in field.currentValue"
				:key="index"
				class="flex items-center gap-2"
			>
				<input
					type="text"
					class="pkpFormField__input min-w-0 grow"
					:value="text"
					:aria-label="`${field.multilingualLabel} ${index + 1}`"
					:aria-invalid="shownField.isInvalid"
					:aria-describedby="shownField.isInvalid ? field.errorId : undefined"
					@input="write(index, $event.target.value)"
				/>
				<PkpButton
					size-variant="compact"
					icon="ChevronUp"
					:is-disabled="index === 0"
					:aria-label="t('common.orderUp', {itemTitle: nameOf(index)})"
					@click="move(index, index - 1)"
				/>
				<PkpButton
					size-variant="compact"
					icon="ChevronDown"
					:is-disabled="index === field.currentValue.length - 1"
					:aria-label="t('common.orderDown', {itemTitle: nameOf(index)})"
					@click="move(index, index + 1)"
				/>
				<PkpButton
					size-variant="compact"
					icon="Cancel"
					is-warnable
					:aria-label="t('common.removeItem', {item: nameOf(index)})"
					@click="remove(index)"
				/>
			</li>
		</ol>
		<PkpButton ref="addButton" class="mt-2" @click="add">
			{{ t('manager.reviewFormElements.addResponseItem') }}
		</PkpButton>
	</FieldFrame>
</template>

<script setup>
import {computed, nextTick, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import {useLocalize} from '@/composables/useLocalize';
import {addOption, moveOption, removeOption} from './reviewFormOptions.js';

/** A list of texts in every language, see reviewFormOptions.js */
const props = defineProps(fieldProps);
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);
const {t} = useLocalize();

/** Messages about the list as a whole are shown once. */
const shownField = computed(() => {
	const all = props.allErrors[props.name];
	const errors =
		Array.isArray(all) && field.isPrimaryLocale ? all : field.errors;
	return {...field, errors, isInvalid: errors.length > 0};
});

const nameOf = (index) => field.currentValue[index] || String(index + 1);

function write(index, text) {
	field.currentValue = field.currentValue.with(index, text);
}

/** Without a language: adding, moving and removing changes the lists of all. */
function change(value) {
	emit('change', props.name, 'value', value);
}

const list = ref(null);
const addButton = ref(null);

async function focusInput(index) {
	await nextTick();
	list.value.querySelectorAll('input')[index]?.focus();
}

function add() {
	const index = field.currentValue.length;
	change(addOption(props.value));
	focusInput(index);
}

function move(from, to) {
	change(moveOption(props.value, from, to));
	focusInput(to);
}

async function remove(index) {
	change(removeOption(props.value, index));
	await nextTick();
	addButton.value.$el.focus();
}
</script>
