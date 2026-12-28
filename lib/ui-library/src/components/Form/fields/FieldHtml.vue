<template>
	<div class="pkpFormField pkpFormField--html">
		<div class="pkpFormField__heading">
			<FormFieldLabel is-group :label="label" class="align-middle" />
			<template v-if="tooltip">
				<Tooltip aria-hidden="true" :tooltip="tooltip" label="" />
				<span v-strip-unsafe-html="tooltip" class="-screenReader" />
			</template>
		</div>
		<div
			v-strip-unsafe-html="description"
			class="pkpFormField__control pkpFormField__control--html semantic-defaults"
		/>
	</div>
</template>

<script setup>
import FormFieldLabel from '@/components/Form/FormFieldLabel.vue';
import {fieldEmits, fieldProps} from '@/components/Form/useField';
import Tooltip from '@/components/Tooltip/Tooltip.vue';

defineProps({
	...fieldProps,
	/** It only shows its description. */
	value: {type: null, default: ''},
});
defineEmits(fieldEmits);
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField__control--html {
	font-size: @font-sml;
	line-height: 1.8em;

	p:first-child {
		margin-top: 0;
	}

	p:last-child {
		margin-bottom: 0;
	}
}
</style>
