<template>
	<FieldFrame :field="field" is-group class="pkpFormField--options">
		<label
			v-for="option in shownOptions"
			:key="option.value"
			class="pkpFormField--options__option"
		>
			<input
				class="pkpFormField--options__input"
				type="radio"
				:checked="
					option.isInput
						? isOwnText
						: !isOwnText && field.currentValue === option.value
				"
				:name="field.inputName"
				:aria-describedby="field.describedBy"
				:aria-invalid="field.isInvalid"
				:disabled="option.disabled"
				@change="option.isInput ? chooseOwnText() : choose(option)"
			/>
			<span v-if="option.label" dir="auto">{{ option.label }}</span>
			<input
				v-if="option.isInput"
				ref="ownTextInputs"
				:value="ownText"
				class="pkpFormField__input pkpFormField--options__input--text"
				type="text"
				:aria-label="option.label"
				:aria-describedby="field.describedBy"
				:aria-invalid="field.isInvalid"
				:disabled="option.disabled"
				@focus="chooseOwnText"
				@input="writeOwnText($event.target.value)"
			/>
		</label>
		<FieldProgress :field="field" />
	</FieldFrame>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';

const props = defineProps({
	...fieldProps,
	/**
	 * `[{value, label}]`, for a multilingual field such a list for each language. The
	 * one with `isInput` has a text field for a value that is not in the list.
	 */
	options: {type: [Array, Object], required: true},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

const shownOptions = computed(() =>
	props.isMultilingual ? props.options[props.localeKey] : props.options,
);
const isOwnText = ref(false);
const ownText = ref('');
const ownTextInputs = ref([]);

watch(
	[() => field.currentValue, shownOptions],
	([value, options]) => {
		if (isOwnText.value && value === ownText.value) {
			return; // Also when somebody types one that is in the list.
		}
		isOwnText.value =
			(value ?? null) !== null &&
			!!options &&
			!options.some((option) => !option.isInput && option.value === value);
		if (isOwnText.value) {
			ownText.value = value;
		}
	},
	{immediate: true},
);

function choose({value}) {
	isOwnText.value = false;
	field.currentValue = value;
}

function writeOwnText(text) {
	isOwnText.value = true;
	ownText.value = text;
	field.currentValue = text;
}

function chooseOwnText() {
	if (!isOwnText.value) {
		writeOwnText(ownText.value);
	}
	ownTextInputs.value[0].focus();
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--options__input--text {
	display: inline-block;
	margin-inline-start: 0.5em;
	padding: 0 0.5em;
	line-height: 1.8rem;
	height: 1.8rem;
}
</style>
