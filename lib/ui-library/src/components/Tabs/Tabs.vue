<template>
	<div class="pkpTabs" :class="{'pkpTabs--side': isSideTabs}">
		<div
			ref="buttons"
			class="pkpTabs__buttons"
			role="tablist"
			:aria-label="label || null"
			:aria-orientation="isSideTabs ? 'vertical' : 'horizontal'"
			@keydown="onKeydown"
		>
			<button
				v-for="tab in tabs"
				:id="tab.id + '-button'"
				:key="tab.id"
				:aria-selected="currentTab === tab.id"
				:aria-controls="tab.id"
				class="pkpTabs__button"
				role="tab"
				:disabled="tab.isDisabled"
				:tabindex="currentTab === tab.id ? 0 : -1"
				@click="openTab(tab)"
			>
				<template v-if="tab.icon">
					<Icon :icon="tab.icon" class="h-4 w-4" />
					<span class="-screenReader">{{ tab.label }}</span>
				</template>
				<template v-else>
					{{ tab.label }}
				</template>
				<Badge v-if="tab.badge">{{ tab.badge }}</Badge>
			</button>
		</div>
		<slot />
	</div>
</template>

<script setup>
import {computed, ref, useTemplateRef} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useSlotRegister} from '@/composables/useSlotRegister';

const props = defineProps({
	/** For assistive technology, unless a heading right before the tabs says it */
	label: {type: String, default: ''},
	/** The buttons stand beside the content. */
	isSideTabs: Boolean,
	/** The id of the open tab, with `v-model:active-tab`. Without it the tabs look after it themselves. */
	activeTab: {type: String, default: null},
});
const emit = defineEmits(['update:activeTab']);

const openedTab = ref(null);
const currentTab = computed(
	() => props.activeTab ?? openedTab.value ?? tabs.value[0]?.id,
);
const tabs = useSlotRegister('tabs', currentTab);

const buttons = useTemplateRef('buttons');

function openTab({id}) {
	openedTab.value = id;
	emit('update:activeTab', id);
	// For the arrow keys. A page may open the tab later, with its address.
	buttons.value.children[tabs.value.findIndex((tab) => tab.id === id)].focus();
}

/** The tabs that can be opened go round. */
function onKeydown(event) {
	const openTabs = tabs.value.filter(({isDisabled}) => !isDisabled);
	const index = openTabs.findIndex(({id}) => id === currentTab.value);
	const previous = openTabs.at(index - 1);
	const next = openTabs[index + 1] ?? openTabs[0];
	const tab = {
		Home: openTabs[0],
		End: openTabs.at(-1),
		ArrowLeft: previous,
		ArrowRight: next,
		...(props.isSideTabs && {ArrowUp: previous, ArrowDown: next}),
	}[event.key];

	if (tab && !event.altKey && !event.ctrlKey && !event.metaKey) {
		event.preventDefault();
		openTab(tab);
	}
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpTabs {
	margin: 0;
	list-style: none;
	font-size: @font-sml;
}

.pkpTabs__button {
	position: relative;
	display: inline-block;
	padding: 0.8rem 1em;
	line-height: 1.4rem;
	border: @bg-border-light;
	border-top-left-radius: @radius;
	border-top-right-radius: @radius;
	background: @lift;
	text-decoration: none;
	font-weight: @bold;
	color: @primary;

	&:before {
		content: '';
		position: absolute;
		top: -1px;
		left: 50%;
		transform: translateX(-50%);
		width: 25%;
		height: 2px;
		background: transparent;
		transition: all 0.2s;
	}

	/* Ensure focus is visible at all times */
	&:focus {
		outline: 0;

		&:after {
			content: '';
			position: absolute;
			bottom: 0.375rem;
			width: 0.25rem;
			height: 0.25rem;
			left: 50%;
			transform: translateX(-50%);
			background-color: @text-light-rgba;
			border-radius: 0.125rem;
		}
	}

	+ .pkpTabs__button {
		margin-inline-start: 0.25rem;
	}

	.pkpBadge {
		margin-inline-start: 0.25em;
		margin-bottom: -3px; // Prevent change to tab height
		padding-left: 0.5em;
		padding-right: 0.5em;
		min-width: 2.25em; // Give single-digit badges a rounder shape
		border-color: @bg-border-color;
		background: @lift;
	}
}

.pkpTabs__button:focus:before,
.pkpTabs__button:hover:before,
.pkpTabs__button[aria-selected='true']:before {
	background: @primary-lift;
	width: 100%;
}

.pkpTabs__button[aria-selected='true'] {
	color: @text-light;
}

.pkpTabs__button:disabled {
	color: @text-disabled;
	cursor: not-allowed;

	&:before {
		background: transparent;
	}
}

.pkpTab {
	position: relative;
	padding: 1rem;
	background: @lift;

	&:focus {
		z-index: 2;
	}
}

// Nested tabs
.pkpTabs .pkpTabs {
	margin-left: -1rem;
	margin-right: -1rem;
}

@media (min-width: 767px) {
	.pkpTabs__buttons {
		position: relative;
		top: 1px;
		z-index: 2;
	}

	.pkpTabs__button {
		border-color: transparent;
		background: transparent;
	}

	.pkpTabs__button[aria-selected='true'] {
		border: @bg-border-light;
		border-bottom-color: transparent;
		background: @lift;
	}

	.pkpTab {
		padding: 2rem;
		border: @bg-border-light;
		border-radius: @radius;
	}

	/* Nested tabs */
	.pkpTabs .pkpTabs {
		margin-left: -2rem;
		margin-right: -2rem;
		margin-bottom: -2rem;

		.pkpTabs__buttons {
			padding-left: 1rem;
			padding-right: 1rem;
		}

		.pkpTab {
			border: none;
			border-top: @bg-border-light;
		}
	}

	/* Side-tabs */
	.pkpTabs--side {
		display: grid;
		grid-template-columns: 192px auto;

		.pkpTabs__buttons {
			padding-left: 0;
			padding-right: 0;
			margin-bottom: 2rem;
			border-inline-end: @bg-border-light;
		}

		.pkpTabs__button {
			display: block;
			width: 100%;
			padding-inline-end: 1rem;
			border-left: none;
			border-right: none;
			border-color: transparent;
			top: auto;
			inset-inline-end: -1px; // overlap right border
			text-align: inherit;

			&:before {
				content: '';
				position: absolute;
				top: 50%;
				inset-inline-start: -2px;
				transform: translateY(-50%);
				height: 25%;
				width: 2px;
				background: transparent;
				transition: all 0.2s;
			}

			&:focus {
				outline: 0;

				&:after {
					top: 50%;
					bottom: auto;
					inset-inline-start: 0.375rem;
					transform: translateY(-50%);
				}
			}

			+ .pkpTabs__button {
				margin-inline-end: 0;
			}
		}

		.pkpTabs__button:focus:before,
		.pkpTabs__button:hover:before,
		.pkpTabs__button[aria-selected='true']:before {
			background: @primary-lift;
			height: 100%;
			width: 2px;
		}

		.pkpTabs__button[aria-selected='true'] {
			border-color: @bg-border-color-light;
			border-left: none;
			border-right: none;
		}
	}

	.pkpTabs .pkpTabs--side .pkpTabs__buttons {
		padding-inline-end: 0;
	}

	.pkpTabs .pkpTabs--side .pkpTab {
		padding-top: 0;
		border-top: none;

		> .pkpForm {
			margin: 0;
			margin-inline-start: calc(-2rem - 1px);
			border: @bg-border-light;
		}

		// Fix off-by-one errors with the locale and side tab border lines
		&:nth-child(2) {
			.pkpForm > .pkpFormPages {
				margin-top: -1px;
			}
		}
	}

	/* Forms in tabs */
	.pkpTab > .pkpForm {
		margin: -2rem;
	}
}
</style>
