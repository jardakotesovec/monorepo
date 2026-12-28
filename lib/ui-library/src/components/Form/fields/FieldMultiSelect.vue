<template>
	<FieldFrame
		:field="field"
		:label-id="field.controlId"
		class="pkpFormField--multiSelect"
		:control-class="{
			'pkpFormField__control--hasMultilingualIndicator': field.hasLanguages,
		}"
	>
		<MultiSelect
			:model-value="field.currentValue ?? []"
			:options="isMultilingual ? options[localeKey] : options"
			:placeholder="placeholder"
			:disabled="disabled"
			:labelled-by="field.controlId"
			:aria-describedby="field.describedBy"
			@update:model-value="field.currentValue = $event"
		/>
		<FieldProgress :field="field" />
	</FieldFrame>
</template>

<script setup>
import MultiSelect from '@/components/MultiSelect/MultiSelect.vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';

const props = defineProps({
	...fieldProps,
	/** `[{value, label}]`, for a multilingual field such a list for each language */
	options: {type: [Array, Object], required: true},
	/** Shown while nothing is chosen */
	placeholder: {type: String, default: null},
	disabled: Boolean,
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);
</script>
