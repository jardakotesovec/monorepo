<template>
	<FieldFrame
		:field="field"
		class="pkpFormField--select"
		:control-class="{
			'pkpFormField__control--hasMultilingualIndicator': field.hasLanguages,
		}"
	>
		<SelectInput
			:id="field.controlId"
			v-model="field.currentValue"
			:options="isMultilingual ? options[localeKey] : options"
			class="pkpFormField__input pkpFormField--select__input"
			:class="`pkpFormField--select__input--size${size}`"
			:name="field.inputName"
			:aria-describedby="field.describedBy"
			:aria-invalid="field.isInvalid"
			:required="field.isRequiredNow"
			:disabled="disabled"
		/>
		<FieldProgress :field="field" />
	</FieldFrame>
</template>

<script setup>
import SelectInput from '@/components/SelectInput/SelectInput.vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';

const props = defineProps({
	...fieldProps,
	/** `[{value, label}]`, for a multilingual field such a list for each language */
	options: {type: [Array, Object], default: () => []},
	size: {
		type: String,
		default: 'normal',
		validator: (size) => ['normal', 'large'].includes(size),
	},
	disabled: Boolean,
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--select__input--sizenormal {
	width: 20em;
}

.pkpFormField--select__input--sizelarge {
	width: 100%;
}

.pkpFormField--select__input:-moz-focusring {
	color: transparent;
	text-shadow: 0 0 0 @text;
}

.pkpFormField__control--hasMultilingualIndicator .pkpFormField--select__input {
	padding-inline-start: 3rem;
}

.pkpFormField--select .multilingualProgress {
	position: absolute;
	top: 0;
	inset-inline-start: 0;

	button {
		position: absolute;
		top: 0;
		bottom: 0;
		inset-inline-start: 0;
		width: 2.5rem;
		height: 2.5rem;
		border: 1px solid transparent;
		border-inline-end: @bg-border;

		&:focus {
			outline: 0;
			border-color: @primary;
			box-shadow: 0 3px 0 @primary;
		}
	}
}

.pkpFormField__control:has(.pkpFormField--select__input:hover)
	.multilingualProgress
	button {
	border-color: @shade;
}

.pkpFormField__control:has(.pkpFormField--select__input:focus)
	.multilingualProgress
	button {
	border-color: @primary;
}
</style>
