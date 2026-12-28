<template>
	<FieldFrame
		:field="field"
		class="pkpFormField--textarea"
		:class="`pkpFormField--${size}`"
	>
		<textarea
			:id="field.controlId"
			v-model="field.currentValue"
			class="pkpFormField__input pkpFormField--textarea__input"
			:name="field.inputName"
			:aria-describedby="field.describedBy"
			:aria-invalid="field.isInvalid"
			:required="field.isRequiredNow"
		></textarea>
		<FieldProgress :field="field" />
	</FieldFrame>
</template>

<script setup>
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';

const props = defineProps({
	...fieldProps,
	size: {
		type: String,
		default: 'normal',
		validator: (size) =>
			['small', 'small-height', 'normal', 'large'].includes(size),
	},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--textarea__input {
	// The text runs as its language does, whatever the direction of the interface.
	unicode-bidi: plaintext;
	padding-top: 0.5em;
	padding-bottom: 0.5em;
	height: 20em;
	width: 100%;
	line-height: 1.8em;
}

.pkpFormField--small .pkpFormField--textarea__input {
	max-width: 20em;
	height: 8em;
}

.pkpFormField--small-height .pkpFormField--textarea__input {
	height: 10em;
}

.pkpFormField--large .pkpFormField--textarea__input {
	height: 40em;
}
</style>
