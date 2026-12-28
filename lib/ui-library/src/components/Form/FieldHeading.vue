<template>
	<FormFieldLabel
		:id="labelId"
		:control-id="labelId ? undefined : (controlId ?? field.controlId)"
		:is-group="isGroup"
		:label="field.label"
		:locale-label="field.localeLabel"
		:multilingual-label="field.multilingualLabel"
		:is-required="field.showRequired"
		class="align-middle"
		@click="$emit('label-click')"
	/>
	<template v-if="field.tooltip">
		<Tooltip aria-hidden="true" :tooltip="field.tooltip" label="" />
		<span
			:id="field.tooltipId"
			v-strip-unsafe-html="field.tooltip"
			class="-screenReader"
		/>
	</template>
</template>

<script setup>
import FormFieldLabel from './FormFieldLabel.vue';
import Tooltip from '@/components/Tooltip/Tooltip.vue';

/** The label of a field and its tooltip */
defineProps({
	/** From `useField()` */
	field: {type: Object, required: true},
	/** For a legend, which has no single input */
	isGroup: Boolean,
	/** The input of the label, if it is not that with `field.controlId` */
	controlId: {type: String, default: undefined},
	/** For what is no input: it refers to the label with this id. */
	labelId: {type: String, default: undefined},
});

defineEmits(['label-click']);
</script>
