<template>
	<div
		class="pkpFilter pkpFilter--slider"
		:class="{'pkpFilter--disabled': !isFilterActive}"
	>
		<button
			v-if="isFilterActive"
			class="pkpFilter__remove"
			@click="slider.remove"
		>
			<Icon icon="Cancel" class="h-4 w-4 text-negative" />
			<span class="-screenReader">
				{{ t('common.filterRemove', {filterTitle: title}) }}
			</span>
		</button>
		<button v-else class="pkpFilter__add" @click="slider.add">
			<Icon icon="Add" class="h-4 w-4" />
			<span class="-screenReader">
				{{ t('common.filterAdd', {filterTitle: title}) }}
			</span>
		</button>
		<div
			class="pkpFilter__inputTitle"
			aria-hidden="true"
			@click="isFilterActive ? slider.remove() : slider.add()"
		>
			{{ title }}
		</div>
		<div class="pkpFilter__input pkpFilter__input--slider">
			<label class="-screenReader" :for="inputId">{{ title }}</label>
			<input
				:id="inputId"
				v-model.number="currentValue"
				type="range"
				:max="max"
				:min="min"
				:disabled="!isFilterActive"
			/>
			<output
				v-if="isFilterActive"
				:for="inputId"
				class="pkpFilter__value"
				:style="valueStyle"
			>
				<span class="pkpFilter__valueCaret" aria-hidden="true" />
				<span
					v-if="useStars"
					aria-hidden="true"
					class="pkpFilter__value--stars"
				>
					<Icon
						v-for="i in 5"
						:key="i"
						:icon="i <= currentValue ? 'StarTicked' : 'Star'"
						class="h-4 w-4"
					/>
				</span>
				<template v-else>
					{{ valueLabel.replace('{$value}', currentValue) }}
				</template>
			</output>
		</div>
	</div>
</template>

<script setup>
import {computed, useId} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useFilterSlider} from './useFilterSlider.js';

const props = defineProps({
	/** Whether the filter is on now */
	isFilterActive: Boolean,
	/** The parameter in the API */
	param: {type: String, required: true},
	title: {type: String, required: true},
	value: {type: Number, required: true},
	min: {type: Number, required: true},
	max: {type: Number, required: true},
	/** Shows the value as so many of five stars */
	useStars: Boolean,
	/** A text in which `{$value}` stands for the value */
	valueLabel: {type: String, default: '{$value}'},
});
const emit = defineEmits([
	/** `(param, value)` */
	'add-filter',
	/** `(param, value)` */
	'remove-filter',
	/** `(param, value)`, when the filter was moved */
	'update-filter',
]);
const {t} = useLocalize();

const inputId = useId();
const slider = useFilterSlider(props, emit);
const {currentValue} = slider;

/** The value stands below the handle, which does not go beyond the ends of the line. */
const valueStyle = computed(() => {
	const position =
		((currentValue.value - props.min) * 100) / (props.max - props.min);
	const offset = 8 + (position / 100) * -17;
	return {insetInlineStart: `calc(${position}% + ${offset}px)`};
});
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFilter--slider {
	position: relative;
	padding-left: 1rem;
	padding-right: 1rem;

	// Make room for the slider value when another filter
	// immediately follows this one
	+ .pkpFilter {
		margin-top: 1rem;
	}
}

.pkpFilter--slider .pkpFilter__add,
.pkpFilter--slider .pkpFilter__remove {
	top: 0.6rem;
}

.pkpFilter__input--slider {
	position: relative;
}

.pkpFilter__inputTitle {
	margin-inline-end: 1rem;
	color: @primary;
	line-height: 1.5em;
	cursor: pointer;
}

.pkpFilter__value {
	position: absolute;
	top: 1.75rem;
	padding: 0.25em;
	background-color: @bg-anchor;
	border-radius: @radius;
	text-align: center;
	line-height: 1;
	color: @lift;
	transform: translateX(-50%);
	white-space: nowrap;
	z-index: 3;
}

[dir='rtl'] .pkpFilter__value:not(.pkpFilter__value--multirange) {
	transform: translateX(50%);
}

.pkpFilter__valueCaret {
	content: '';
	position: absolute;
	width: 0;
	height: 0;
	border-bottom: 0.25rem solid @bg-anchor;
	border-left: 0.25rem solid transparent;
	border-right: 0.25rem solid transparent;
	bottom: 100%;
	left: 50%;
	transform: translateX(-50%);
}

.pkpFilter__value--stars {
	color: @star-on;
}

// Cross-browser range input styles
.pkpFilter__input--slider {
	input[type='range'] {
		-webkit-appearance: none; /* Hides the slider so that custom slider can be made */
		width: 100%; /* Specific width is required for Firefox. */
		background: transparent; /* Otherwise white in Chrome */
		margin-inline-start: 0;
	}

	input[type='range']::-webkit-slider-thumb {
		-webkit-appearance: none;
		height: 1rem;
		width: 1rem;
		border-radius: 50%;
		background-color: #fff;
		box-shadow: 0.5px 0.5px 2px 1px rgba(0, 0, 0, 0.25);
	}

	// Firefox
	input[type='range']::-moz-range-thumb {
		height: 1rem;
		width: 1rem;
		border-radius: 50%;
		background-color: #fff;
		box-shadow: 0.5px 0.5px 2px 1px rgba(0, 0, 0, 0.25);
	}

	// IE
	input[type='range']::-ms-thumb {
		height: 1rem;
		width: 1rem;
		border-radius: 50%;
		background-color: #fff;
		box-shadow: 0.5px 0.5px 2px 1px rgba(0, 0, 0, 0.25);
	}

	input[type='range']::-ms-track {
		width: 100%;
		cursor: pointer;

		/* Hides the slider so custom styles can be added */
		background: transparent;
		border-color: transparent;
		color: transparent;
	}

	input[type='range']::-webkit-slider-runnable-track {
		width: 100%;
		height: 5px;
		cursor: pointer;
		border-radius: 1rem;
		background-color: @primary;
	}

	input[type='range']:focus::-webkit-slider-runnable-track {
		background: #367ebd;
	}

	input[type='range']::-moz-range-track {
		width: 100%;
		height: 5px;
		cursor: pointer;
		border-radius: 1rem;
		background-color: @primary;
	}

	input[type='range']::-ms-track {
		width: 100%;
		height: 5px;
		cursor: pointer;
		border-radius: 1rem;
		background-color: @primary;
	}
	input[type='range']::-ms-fill-lower {
		background: @primary;
		border-radius: 1rem;
	}
	input[type='range']:focus::-ms-fill-lower {
		background: @primary;
	}
	input[type='range']::-ms-fill-upper {
		background: @primary;
		border-radius: 1rem;
	}
	input[type='range']:focus::-ms-fill-upper {
		background: @primary;
	}
}

.pkpFilter--disabled {
	.pkpFilter__input--slider {
		opacity: 0.5;
	}

	input[type='range']::-webkit-slider-runnable-track {
		background-color: @bg-dark;
	}

	input[type='range']::-moz-range-track {
		background-color: @bg-dark;
	}

	input[type='range']::-ms-track {
		background-color: @bg-dark;
	}

	input[type='range']::-ms-fill-lower {
		background: @bg-dark;
	}

	input[type='range']:focus::-ms-fill-lower {
		background: @bg-dark;
	}

	input[type='range']::-ms-fill-upper {
		background: @bg-dark;
	}

	input[type='range']:focus::-ms-fill-upper {
		background: @bg-dark;
	}
}
</style>
