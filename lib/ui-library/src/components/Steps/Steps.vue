<template>
	<div
		ref="root"
		class="pkpSteps"
		:class="{'pkpSteps--collapsed': isCollapsed}"
	>
		<div
			ref="buttons"
			class="pkpSteps__buttonWrapper"
			:class="{'-screenReader': steps.length === 1}"
		>
			<span class="pkpSteps__line" aria-hidden="true" />
			<span
				class="pkpSteps__line pkpSteps__line__started"
				:style="{insetInlineEnd: startedLineEnd}"
				aria-hidden="true"
			/>
			<ol class="pkpSteps__buttons" :aria-label="label">
				<li
					v-for="(step, i) in steps"
					:key="step.id"
					class="pkpSteps__step"
					:class="{
						'-screenReader': isCollapsed && !areAllShown && current !== step.id,
					}"
				>
					<span>
						<button
							v-if="startedSteps.includes(step.id)"
							class="pkpSteps__step__label"
							:class="{
								'pkpSteps__step__label--current': current === step.id,
								'pkpSteps__step__label--completed':
									current !== step.id && isCompleted(step),
							}"
							@click="emit('step:open', step.id)"
						>
							<span class="pkpSteps__step__number">
								<Icon
									v-if="current !== step.id && isCompleted(step)"
									icon="Complete"
									class="h-4 w-4"
								/>
								<template v-else>{{ i + 1 }}</template>
							</span>
							{{ step.label }}
						</button>
						<span v-else class="pkpSteps__step__label">
							<span class="pkpSteps__step__number">{{ i + 1 }}</span>
							{{ step.label }}
						</span>
					</span>
				</li>
			</ol>
			<div v-if="isCollapsed" class="pkpSteps__controls" aria-hidden="true">
				<span class="relative bottom-1 me-1 text-lg-normal">
					{{ progress }}
				</span>
				<PkpButton class="!px-2 !py-1" @click="areAllShown = !areAllShown">
					<span class="-screenReader">{{ showStepsLabel }}</span>
					<Icon
						:icon="areAllShown ? 'ChevronUp' : 'ChevronDown'"
						class="h-5 w-5"
					/>
				</PkpButton>
			</div>
		</div>
		<slot />
	</div>
</template>

<script setup>
import {computed, nextTick, ref, toRef, useTemplateRef, watch} from 'vue';
import {useDebounceFn, useResizeObserver} from '@vueuse/core';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useDirection} from '@/composables/useDirection';
import {useSlotRegister} from '@/composables/useSlotRegister';
import {focusFirstIn} from '@/utils/focus';

const props = defineProps({
	/** The id of the step that is shown */
	current: {type: String, required: true},
	/** The ids of the steps that can be opened. All but the last are complete. */
	startedSteps: {type: Array, required: true},
	/** For assistive technology: what the steps are for */
	label: {type: String, required: true},
	/** Where there is little place: a text with `{$current}` and `{$total}` */
	progressLabel: {type: String, required: true},
	/** The label of the button that shows all steps where there is little place */
	showStepsLabel: {type: String, required: true},
});
const emit = defineEmits([
	/** Another step should be shown. With its id */
	'step:open',
]);

const steps = useSlotRegister('steps', toRef(props, 'current'));

const root = useTemplateRef('root');
const buttons = useTemplateRef('buttons');
const direction = useDirection();

const isCompleted = (step) => props.startedSteps.slice(0, -1).includes(step.id);

const progress = computed(() =>
	props.progressLabel
		.replace(
			'{$current}',
			1 + steps.value.findIndex(({id}) => id === props.current),
		)
		.replace('{$total}', steps.value.length),
);

/** Without the place for all steps only the current one is shown. */
const isCollapsed = ref(false);
const areAllShown = ref(false);
/** The line through the steps has another color up to the last one that was started. */
const startedLineEnd = ref('auto');

/** From where the label begins to the end of the line, which is on the left in Arabic */
function getDistanceToEnd({offsetLeft, offsetWidth}) {
	return direction.value === 'rtl'
		? offsetLeft + offsetWidth
		: buttons.value.offsetWidth - offsetLeft;
}

function measure() {
	if (!buttons.value) {
		return;
	}
	const width = buttons.value.offsetWidth;
	const labels = [...buttons.value.querySelectorAll('.pkpSteps__step__label')];

	const wasCollapsed = isCollapsed.value;
	isCollapsed.value =
		labels.reduce(
			(sum, {parentElement}) => sum + parentElement.offsetWidth,
			0,
		) > width;
	if (isCollapsed.value && !wasCollapsed) {
		areAllShown.value = false;
	}

	const lastStarted = steps.value.findLastIndex(({id}) =>
		props.startedSteps.includes(id),
	);
	startedLineEnd.value =
		lastStarted > 0 ? `${getDistanceToEnd(labels[lastStarted])}px` : 'auto';
}
useResizeObserver(root, useDebounceFn(measure, 100));

watch(
	() => props.current,
	async () => {
		await nextTick();
		measure();
		focusFirstIn(root.value?.querySelector('.pkpStep:not([hidden])'));
	},
);
</script>

<style lang="less">
@import '../../styles/_import';

.pkpSteps__buttonWrapper {
	position: relative;
	display: flex;
	justify-content: space-between;
	background: @lift;
}

.pkpSteps__buttons {
	display: flex;
	justify-content: space-between;
	align-items: center;
	width: 100%;
	margin: 0;
	padding: 0;
	// Align buttons with controls when collapsed
	margin-top: 1px;
}

.pkpSteps__controls,
.pkpSteps__button {
	// Prevents flex from forcing the button to two lines
	white-space: nowrap;
}

.pkpSteps__controls {
	padding: 0.75rem;
}

.pkpSteps__step {
	list-style: none;
	// Make line-height consistent for button and span labels
	line-height: @line-sml;
}

.pkpSteps__step__label {
	position: relative;
	display: inline-block;
	padding: 1em;
	border: none;
	text-decoration: none;
	font-size: @font-sml;
	font-weight: @bold;
	color: @text-light;
	white-space: nowrap;
	// cover the line connecting each step
	background: @lift;
	z-index: 2;

	&:hover,
	&:focus {
		outline: 0;
	}
}

.pkpSteps__step__number {
	display: inline-block;
	padding: 0;
	width: 2.5em;
	height: 2.5em;
	line-height: 2.25em;
	border: @bg-border;
	border-radius: 50%;
	font-size: @font-tiny;
	text-align: center;
	margin-inline-end: 0.25rem;
	// Align with the text
	position: relative;
	top: -1px;
	outline-offset: 2px;
}

.pkpSteps__step__label--completed {
	color: @text;

	.pkpSteps__step__number {
		background: @primary;
		color: @lift;
		border-color: transparent;
	}

	&:hover {
		.pkpSteps__step__number {
			outline: @bg-border;
		}
	}

	&:focus {
		.pkpSteps__step__number {
			outline: 2px solid @primary;
		}
	}
}

.pkpSteps__step__label--current {
	color: @primary;

	.pkpSteps__step__number {
		border-color: @primary;
	}
}

.pkpSteps__line {
	position: absolute;
	top: 50%;
	left: 0;
	right: 0;
	height: 1px;
	transform: translateY(-1px);
	background: @bg-border-color;
	z-index: 1;
}

.pkpSteps__line__started {
	inset-inline-end: auto;
	background: @primary;
}

.pkpSteps--collapsed {
	.pkpSteps__line,
	.pkpSteps__line__started {
		display: none;
	}

	.pkpSteps__buttons {
		flex-direction: column;
		align-items: flex-start;
	}
}
</style>
