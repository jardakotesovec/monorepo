<template>
	<FieldFrame :field="field" is-group class="pkpFormField--color">
		<ColorPicker
			:model-value="field.currentValue"
			disable-alpha
			@update:model-value="setColor"
		/>
	</FieldFrame>
</template>

<script setup>
import {Chrome as ColorPicker} from '@lk77/vue3-color';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';

const props = defineProps(fieldProps);
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

/** The picker says so also when it gets its first color. */
function setColor({hex}) {
	if (hex !== field.currentValue) {
		field.currentValue = hex;
	}
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--color {
	padding: 0;
	border: none;
}

.pkpFormField--color .vc-chrome {
	box-shadow: none;
	border: @bg-border;
	border-radius: 2px;
}
</style>
