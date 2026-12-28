<template>
	<div ref="root" class="pkpDateRange" @focusout="closeOnLeave">
		<span class="-screenReader">{{ t('stats.dateRange') }}</span>
		<span class="pkpDateRange__current">{{ currentRange }}</span>
		<button
			ref="toggleButton"
			type="button"
			class="pkpDateRange__button"
			:aria-expanded="isOpen"
			@click="toggle"
			@keydown.esc="close"
		>
			<div
				class="flex h-8 w-8 items-center justify-center border-e border-e-light border-opacity-40 text-primary"
			>
				<Icon icon="Calendar" class="h-5 w-5" :inline="true" />
			</div>
			<span class="-screenReader">{{ t('stats.dateRange.change') }}</span>
		</button>
		<div
			v-if="isOpen"
			class="pkpDateRange__options"
			tabindex="-1"
			@keydown.esc.stop="close"
		>
			<div v-if="options.length" class="pkpDateRange__optionGroup">
				<div v-for="option in options" :key="option.label">
					<button
						type="button"
						class="pkpDateRange__option"
						@click="choose(option.startDate, option.endDate)"
					>
						{{ option.label }}
					</button>
				</div>
			</div>
			<form
				class="pkpDateRange__optionGroup pkpDateRange__form"
				novalidate
				@submit.prevent="applyCustomRange"
			>
				<fieldset class="pkpDateRange__inputGroup">
					<legend>{{ t('stats.dateRange.customRange') }}</legend>
					<div :id="`${uid}-instructions`" class="-screenReader">
						{{ t('stats.dateRange.instructions') }}
					</div>
					<label>
						<span class="-screenReader">{{ t('stats.dateRange.from') }}</span>
						<input
							v-model.trim="typedStart"
							class="pkpDateRange__input pkpDateRange__input--start"
							placeholder="YYYY-MM-DD"
							:aria-describedby="`${uid}-instructions ${uid}-error`"
							:aria-invalid="!!errorMessage"
						/>
					</label>
					<span class="pkpDateRange__separator">—</span>
					<label>
						<span class="-screenReader">{{ t('stats.dateRange.to') }}</span>
						<input
							v-model.trim="typedEnd"
							class="pkpDateRange__input pkpDateRange__input--end"
							placeholder="YYYY-MM-DD"
							:aria-describedby="`${uid}-instructions ${uid}-error`"
							:aria-invalid="!!errorMessage"
						/>
					</label>
				</fieldset>
				<PkpButton type="submit">{{ t('stats.dateRange.apply') }}</PkpButton>
				<div
					v-if="errorMessage"
					:id="`${uid}-error`"
					class="pt-2 text-base-normal"
					role="alert"
				>
					<Icon icon="Error" class="me-1 h-5 w-5" :inline="true" />
					<span class="align-middle">{{ errorMessage }}</span>
				</div>
			</form>
		</div>
	</div>
</template>

<script setup>
import {computed, ref, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import {findDateRangeProblem} from './dateRange.js';

const props = defineProps({
	/** The current start, <code>YYYY-MM-DD</code>. Empty if the range has none. */
	startDate: {type: String, default: ''},
	/** The current end, <code>YYYY-MM-DD</code>. Empty if the range has none. */
	endDate: {type: String, default: ''},
	/** The first day that can be chosen */
	startDateMin: {type: String, default: ''},
	/** The last day that can be chosen */
	endDateMax: {type: String, default: ''},
	/** Ranges to choose with one click: `[{label, startDate, endDate}]` */
	options: {type: Array, default: () => []},
});

const emit = defineEmits([
	/** Another range was chosen: `(startDate, endDate)` */
	'set-range',
]);

const {t} = useLocalize();
const uid = useId();
const root = ref(null);
const toggleButton = ref(null);
const isOpen = ref(false);
const typedStart = ref('');
const typedEnd = ref('');
const errorMessage = ref('');

const currentRange = computed(() => {
	if (props.startDate && props.endDate) {
		return `${props.startDate} — ${props.endDate}`;
	}
	if (props.startDate) {
		return t('stats.dateRange.sinceDate', {date: props.startDate});
	}
	return props.endDate
		? t('stats.dateRange.untilDate', {date: props.endDate})
		: t('stats.dateRange.allDates');
});

function toggle() {
	if (isOpen.value) {
		return close();
	}
	typedStart.value = props.startDate;
	typedEnd.value = props.endDate;
	errorMessage.value = '';
	isOpen.value = true;
}

function close() {
	isOpen.value = false;
	toggleButton.value.focus();
}

/** A click on something that takes no focus, e.g. a label, does not leave it. */
function closeOnLeave({relatedTarget}) {
	if (relatedTarget && !root.value.contains(relatedTarget)) {
		isOpen.value = false;
	}
}

function choose(startDate, endDate) {
	emit('set-range', startDate, endDate);
	close();
}

function applyCustomRange() {
	const range = {startDate: typedStart.value, endDate: typedEnd.value};
	const problem = findDateRangeProblem(range, {
		min: props.startDateMin,
		max: props.endDateMax,
	});

	if (problem) {
		errorMessage.value = getMessage(problem);
		return;
	}
	choose(range.startDate, range.endDate);
}

function getMessage(problem) {
	return {
		format: () => t('stats.dateRange.invalidDate'),
		missing: () => t('stats.dateRange.dateDoesNotExist'),
		order: () => t('stats.dateRange.invalidDateRange'),
		tooEarly: () =>
			t('stats.dateRange.invalidStartDateMin', {date: props.startDateMin}),
		tooLate: () =>
			t('stats.dateRange.invalidEndDateMax', {date: props.endDateMax}),
	}[problem]();
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpDateRange {
	position: relative;
	display: inline-block;
	min-width: 12em;
	height: calc(2rem + 2px);
	background: @lift;
	font-size: @font-sml;
}

.pkpDateRange__current {
	margin-inline-start: 2rem;
	padding: 0.5rem;
	line-height: calc(2rem + 2px);
	font-weight: @bold;
	color: @primary;
}

.pkpDateRange__button {
	position: absolute;
	top: 0;
	inset-inline-start: 0;
	width: 100%;
	height: 100%;
	background: transparent;
	border: @bg-border-light;
	border-radius: @radius;
	box-shadow: 0 1px 0 @bg-border-color-light;
	cursor: pointer;

	&:hover,
	&:focus {
		border-color: @primary;
		outline: 0;

		div {
			@apply border-e-primary;
		}
	}
}

.pkpDateRange__options {
	position: absolute;
	z-index: 9999;
	top: 100%;
	inset-inline-start: 0;
	margin-top: -1px;
	width: 100%;
	min-width: 18rem;
	background: @lift;
	border: @bg-border-light;
}

.pkpDateRange__optionGroup {
	padding: 0.5rem;

	+ .pkpDateRange__optionGroup {
		border-top: @bg-border-light;
	}
}

.pkpDateRange__option {
	display: inline-block;
	padding: 0.25rem;
	margin-inline-start: -0.25rem;
	border: none;
	border-radius: @radius;
	box-shadow: none;
	background: transparent;
	color: @primary;
	cursor: pointer;

	&:hover {
		color: @primary-lift;
	}

	&:focus {
		box-shadow: 0 0 0 1px @primary;
		outline: 0;
	}
}

.pkpDateRange__form {
	font-size: @font-tiny;
	line-height: 1.5em;

	legend {
		font-weight: @bold;
		margin-bottom: 0.25rem;
	}

	.pkpButton {
		font-size: @font-tiny;
		line-height: 1.5em;
		margin-inline-start: 0.25em;
		padding: 0.25rem 0.5rem;
	}
}

.pkpDateRange__inputGroup {
	display: inline-block;
	margin: 0;
	padding: 0;
	border: none;
}

.pkpDateRange__input {
	margin: 0;
	padding: 0.25rem 0.5em;
	max-width: 7.5em;
	border: @bg-border;
	border-radius: @radius;
	font-size: @font-tiny;
	line-height: 1.5em;

	&:focus {
		border-color: @primary;
	}
}

.pkpDateRange__separator {
	color: @bg-border-color;
}
</style>
