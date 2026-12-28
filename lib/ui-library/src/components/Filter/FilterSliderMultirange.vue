<template>
	<div
		class="pkpFilter pkpFilter--slider pkpFilter--sliderMultirange"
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
		<fieldset
			class="pkpFilter__input pkpFilter__input--slider pkpFilter__input--sliderMultirange"
		>
			<legend class="-screenReader">{{ title }}</legend>
			<div class="pkpFilter__multirangeInput">
				<label class="-screenReader" :for="`${inputId}-more`">
					{{ moreThanLabel }}
				</label>
				<input
					:id="`${inputId}-more`"
					v-model.number="currentValue[0]"
					type="range"
					:max="Math.min(max, currentValue[1])"
					:min="min"
					:disabled="!isFilterActive"
				/>
			</div>
			<div class="pkpFilter__multirangeInput">
				<label class="-screenReader" :for="`${inputId}-less`">
					{{ lessThanLabel }}
				</label>
				<input
					:id="`${inputId}-less`"
					v-model.number="currentValue[1]"
					type="range"
					:max="max"
					:min="Math.max(min, currentValue[0])"
					:disabled="!isFilterActive"
				/>
			</div>
		</fieldset>
		<div
			class="pkpFilter__value pkpFilter__value--multirange"
			aria-hidden="true"
		>
			<span class="pkpFilter__valueCaret" aria-hidden="true" />
			{{
				valueLabel
					.replace('{$min}', currentValue[0])
					.replace('{$max}', currentValue[1])
			}}
		</div>
	</div>
</template>

<script setup>
import {useId} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useFilterSlider} from './useFilterSlider.js';

const props = defineProps({
	/** Whether the filter is on now */
	isFilterActive: Boolean,
	/** The parameter in the API */
	param: {type: String, required: true},
	title: {type: String, required: true},
	/** `[from, to]` */
	value: {type: Array, required: true},
	min: {type: Number, required: true},
	max: {type: Number, required: true},
	/** For screen readers: the name of the higher value */
	lessThanLabel: {type: String, required: true},
	/** For screen readers: the name of the lower value */
	moreThanLabel: {type: String, required: true},
	/** A text with `{$min}` and `{$max}` */
	valueLabel: {type: String, required: true},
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
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFilter__input--sliderMultirange {
	display: flex;
	margin: 0;
	padding: 0;
	border: none;
}

.pkpFilter__multirangeInput {
	position: relative;
	width: 100%;
}

.pkpFilter__value--multirange {
	position: relative;
	left: 50%;
	top: -0.5rem;
	display: inline-block;
}

.pkpFilter--disabled {
	.pkpFilter__value--multirange {
		opacity: 0;
	}
}
</style>
