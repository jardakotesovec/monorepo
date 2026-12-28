<template>
	<FieldFrame
		:field="field"
		is-group
		class="pkpFormField--options"
		:class="{'pkpFormField--optionsOrderable': isOrderable}"
	>
		<!-- Several VueDraggables in a form disturb each other, so there is one only where it is needed. -->
		<component
			:is="isOrderable ? VueDraggable : 'div'"
			v-bind="
				isOrderable && {
					modelValue: shownOptions,
					'onUpdate:modelValue': setOrder,
				}
			"
		>
			<!-- Without an input, a label would give its text to the first button of the orderer. -->
			<component
				:is="allowOnlySorting ? 'div' : 'label'"
				v-for="option in shownOptions"
				:key="option.value"
				class="pkpFormField--options__option"
			>
				<input
					v-if="!allowOnlySorting"
					v-model="selected"
					class="pkpFormField--options__input"
					:value="option.value"
					:type="type"
					:name="field.inputName"
					:aria-describedby="field.describedBy"
					:aria-invalid="field.isInvalid"
					:disabled="option.disabled"
				/>
				<div class="flex flex-col">
					<span
						v-strip-unsafe-html="option.label"
						class="pkpFormField--options__optionLabel"
					/>
					<span
						v-if="option.subLabel"
						v-strip-unsafe-html="option.subLabel"
						class="pkpFormField--options__optionLabel"
					/>
					<span
						v-if="option.subLabelSecondary"
						class="pkpFormField--options__optionLabel text-base-normal text-secondary"
					>
						{{ option.subLabelSecondary }}
					</span>
				</div>
				<Orderer
					v-if="isOrderable"
					:item-id="option.value"
					:item-title="stripHtml(option.label)"
					@up="move(option, -1)"
					@down="move(option, 1)"
				/>
			</component>
		</component>
		<FieldProgress :field="field" />
	</FieldFrame>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import {VueDraggable} from 'vue-draggable-plus';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import Orderer from '@/components/Orderer/Orderer.vue';
import {stripHtml} from '@/utils/html';

const props = defineProps({
	...fieldProps,
	/** Only the order can be changed, all options are part of the value. */
	allowOnlySorting: Boolean,
	type: {
		type: String,
		default: 'checkbox',
		validator: (type) => ['checkbox', 'radio'].includes(type),
	},
	/** The value has the chosen options in the order in which they are here. */
	isOrderable: Boolean,
	/** `[{value, label, subLabel, disabled}]`, for a multilingual field such a list for each language */
	options: {type: [Array, Object], required: true},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

const options = computed(() =>
	props.isMultilingual ? props.options[props.localeKey] : props.options,
);

/** The chosen ones first, in their order. Then the others stay where they are put. */
const shownOptions = ref([]);
watch(options, showOptions, {immediate: true});

function showOptions() {
	if (!props.isOrderable || !field.currentValue?.length) {
		shownOptions.value = options.value;
		return;
	}
	const position = ({value}) => {
		const index = field.currentValue.indexOf(value);
		return index === -1 ? options.value.length : index;
	};
	shownOptions.value = [...options.value].sort(
		(a, b) => position(a) - position(b),
	);
}

const inShownOrder = (values) =>
	shownOptions.value
		.map(({value}) => value)
		.filter((value) => values.includes(value));

const selected = computed({
	get: () => field.currentValue,
	set: (value) => {
		field.currentValue = props.isOrderable ? inShownOrder(value) : value;
	},
});

function setOrder(options) {
	shownOptions.value = options;
	field.currentValue = inShownOrder(field.currentValue);
}

function move(option, by) {
	const from = shownOptions.value.indexOf(option);
	const to = from + by;
	if (to < 0 || to >= shownOptions.value.length) {
		return;
	}
	const moved = [...shownOptions.value];
	moved.splice(from, 1);
	moved.splice(to, 0, option);
	setOrder(moved);
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--options {
	margin: 0;
	padding: 0.5rem 1rem 1rem;
	border: @bg-border;
	border-radius: @radius;
}

.pkpFormField--options > .pkpFormField__legend {
	padding: 0 0.5rem;

	&:empty {
		display: none;
	}
}

.pkpFormField--options > .pkpFormField__description {
	margin-bottom: 1rem;
}

.pkpFormField--options__option {
	position: relative;
	display: flex;
	align-items: flex-start;
	gap: 0.5rem;
	font-size: @font-sml;
	line-height: 1.8em;
	cursor: pointer;

	+ .pkpFormField--options__option {
		margin-top: 0.5rem;
	}
}

.pkpFormField--options__input {
	margin-top: 0.4rem; // align with first line of option text

	&:focus {
		outline: 2px solid @primary;
		outline-offset: 1px;
	}
}

.pkpFormField--options .multilingualProgress {
	margin-top: 1rem;
}

.pkpFormField--options .pkpFieldError {
	&:before {
		display: none;
	}
}

// Adjust when options can be ordered
.pkpFormField--optionsOrderable {
	.pkpFormField--options__option {
		position: relative;
		padding: 0.5rem;
		padding-inline-start: 4rem;
		padding-inline-end: 7rem;
		border: @bg-border-light;
	}
}
</style>
