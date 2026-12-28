<template>
	<FieldFrame
		:field="field"
		:control-id="field.getId('input')"
		class="mt-6 max-w-lg"
		control-class="flex"
	>
		<div class="grow" :class="hasValueLabel ? 'mt-9' : 'mt-3'">
			<div class="px-2" @keydown.capture="onSliderKeydown">
				<Slider
					v-model="field.currentValue"
					:min="min"
					:max="max"
					:step="step"
					class="w-full"
					unstyled
					:aria-label="label"
					:pt="sliderStyling"
				/>
			</div>
			<div class="mt-2 flex justify-between text-base-normal text-secondary">
				<div>{{ minLabel || min }}</div>
				<div>{{ maxLabel || max }}</div>
			</div>
		</div>
		<div class="ms-3 w-48 self-start">
			<div
				v-if="hasValueLabel"
				:id="field.getId('valueLabel')"
				class="mb-1 mt-1 text-base-normal text-secondary"
			>
				{{ displayedValue }}
			</div>
			<input
				:id="field.getId('input')"
				type="number"
				class="pkpFormField__input w-full !pe-2 [&::-webkit-inner-spin-button]:!h-5 [&::-webkit-inner-spin-button]:self-center"
				:min="min"
				:max="max"
				:step="step"
				:value="field.currentValue ?? min"
				:aria-describedby="inputDescribedBy"
				@change="onInputChange"
			/>
		</div>
	</FieldFrame>
</template>

<script setup>
import {computed} from 'vue';
import Slider from 'primevue/slider';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import {replaceLocaleParams} from '@/utils/i18n';

const props = defineProps({
	...fieldProps,
	min: {type: Number, required: true},
	max: {type: Number, required: true},
	step: {type: Number, default: 1},
	minLabel: {type: String, default: null},
	maxLabel: {type: String, default: null},
	/** Translated texts, in which `{$value}` stands for the value */
	valueLabel: {type: String, default: null},
	valueLabelMin: {type: String, default: null},
	valueLabelMax: {type: String, default: null},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

const hasValueLabel = computed(
	() => !!(props.valueLabel || props.valueLabelMin || props.valueLabelMax),
);

const displayedValue = computed(() => {
	const value = field.currentValue;
	const label =
		(value === props.min || (value ?? null) === null
			? props.valueLabelMin
			: value === props.max && props.valueLabelMax) || props.valueLabel;
	return label ? replaceLocaleParams(label, {value}) : value;
});

const inputDescribedBy = computed(
	() =>
		[field.describedBy, hasValueLabel.value && field.getId('valueLabel')]
			.filter(Boolean)
			.join(' ') || undefined,
);

/** The nearest step between min and max */
function normalizeValue(value) {
	const rounded = Math.round(Number(value) / props.step) * props.step;
	return Math.min(props.max, Math.max(props.min, rounded));
}

function onInputChange(event) {
	const value = normalizeValue(event.target.value);
	// Show the corrected value, e.g. 999 becomes 180
	event.target.value = value;
	field.currentValue = value;
}

/** PageUp and PageDown move by 10 steps. */
function onSliderKeydown(event) {
	if (!['PageUp', 'PageDown'].includes(event.code)) {
		return;
	}
	event.preventDefault();
	event.stopPropagation();
	const direction = event.code === 'PageUp' ? 1 : -1;
	field.currentValue = normalizeValue(
		field.currentValue + direction * props.step * 10,
	);
}

const sliderStyling = {
	root: 'relative h-1 w-60 border-0 bg-[#BBBBBB]',
	range: 'absolute start-0 top-0 block h-full bg-primary',
	handle: () => ({
		id: field.controlId,
		'aria-valuetext': displayedValue.value,
		'aria-describedby': field.describedBy,
		class:
			'top-[50%] ms-[-0.5715rem] mt-[-0.5715rem] block h-[1.143rem] w-[1.143rem] cursor-grab rounded-full border-2 border-primary bg-primary ring-primary/50 transition duration-200 hover:border-primary-500 hover:bg-hover focus-visible:outline-none focus-visible:ring',
	}),
};
</script>
