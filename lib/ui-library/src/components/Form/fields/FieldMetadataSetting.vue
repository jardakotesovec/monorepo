<template>
	<FieldFrame
		:field="field"
		is-group
		class="pkpFormField--options pkpFormField--metadata"
	>
		<label
			v-for="option in options"
			:key="option.value"
			class="pkpFormField--options__option"
		>
			<input
				v-model="isEnabled"
				class="pkpFormField--options__input"
				type="checkbox"
				:aria-describedby="field.describedBy"
				:aria-invalid="field.isInvalid"
				:disabled="option.disabled"
			/>
			<span
				v-strip-unsafe-html="option.label"
				class="pkpFormField--options__optionLabel"
			/>
		</label>
		<div v-if="isEnabled" class="pkpFormField--metadata__submissionOptions">
			<label
				v-for="option in submissionOptions"
				:key="option.value"
				class="pkpFormField--options__option"
			>
				<input
					v-model="field.currentValue"
					class="pkpFormField--options__input pkpFormField--metadata__submissionInput"
					type="radio"
					:value="option.value"
					:aria-invalid="field.isInvalid"
					:disabled="option.disabled"
				/>
				<span
					v-strip-unsafe-html="option.label"
					class="pkpFormField--options__optionLabel"
				/>
			</label>
		</div>
	</FieldFrame>
</template>

<script setup>
import {computed} from 'vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';

/** The value is `off`, `enabled`, `requested` or `required`. */
const props = defineProps({
	...fieldProps,
	/** The one that switches it on */
	options: {type: Array, required: true},
	/** What is asked of authors who submit: `enabled`, `requested` and `required` */
	submissionOptions: {type: Array, required: true},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

/** Comes back when it is switched off and on again. */
let lastLevel = 'enabled';

const isEnabled = computed({
	get: () => field.currentValue !== 'off',
	set: (isEnabled) => {
		if (!isEnabled) {
			lastLevel = field.currentValue;
		}
		field.currentValue = isEnabled ? lastLevel : 'off';
	},
});
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--metadata__submissionOptions {
	margin: 1rem -1rem 0;
	padding: 1rem 1rem 0;
	border-top: @bg-border;
}
</style>
