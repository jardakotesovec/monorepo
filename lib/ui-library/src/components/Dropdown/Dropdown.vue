<template>
	<!-- It takes the focus when something in it is pressed that takes none, e.g. a label. Otherwise a side panel around it would. -->
	<div
		ref="root"
		class="pkpDropdown focus:outline-none"
		tabindex="-1"
		@keydown.esc="closeOnEscape"
	>
		<PkpButton
			ref="button"
			:is-active="isActive"
			:is-link="isLink"
			:is-primary="isPrimary"
			:is-warnable="isWarnable"
			:aria-describedby="ariaDescribedBy"
			:aria-controls="id"
			:aria-expanded="isOpen"
			@click="isOpen = !isOpen"
		>
			<slot name="button">
				<Icon v-if="icon" :icon="icon" :inline="true" />
				{{ label }}
				<Icon
					v-if="hasDropdownIcon"
					class="-me-1 h-5 w-5 text-primary"
					icon="Dropdown"
					aria-hidden="true"
				/>
			</slot>
		</PkpButton>
		<div v-if="isOpen" :id="id" class="pkpDropdown__content">
			<slot />
		</div>
		<span v-if="isOpen" class="pkpDropdown__caret" />
	</div>
</template>

<script setup>
import {ref, useId, useTemplateRef} from 'vue';
import {useEventListener} from '@vueuse/core';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';

defineProps({
	/** The ids of elements that describe the button */
	ariaDescribedBy: {type: String, default: undefined},
	label: {type: String, default: ''},
	// See Button
	icon: {type: String, default: ''},
	isActive: Boolean,
	isLink: Boolean,
	isPrimary: Boolean,
	isWarnable: Boolean,
	/** An arrow after the label */
	hasDropdownIcon: Boolean,
});

const id = useId();
const isOpen = ref(false);
const root = useTemplateRef('root');
const button = useTemplateRef('button');

/** Only the dropdown, not the panel it is in */
function closeOnEscape(event) {
	if (isOpen.value) {
		event.stopPropagation();
		isOpen.value = false;
		button.value.$el.focus();
	}
}

function closeIfOutside({target}) {
	if (!root.value?.contains(target)) {
		isOpen.value = false;
	}
}
useEventListener(document, 'focusin', closeIfOutside);
useEventListener(document, 'pointerdown', closeIfOutside);
</script>

<style lang="less">
@import '../../styles/_import';

.pkpDropdown {
	position: relative;
	display: inline-block;
}

.pkpDropdown__content {
	position: absolute;
	top: 100%;
	margin-top: 10px;
	min-width: 100%;
	max-width: 20em;
	border: @bg-border-light;
	border-radius: @radius;
	padding: 0.5rem;
	background: @lift;
	box-shadow: 0 0 1.5rem rgba(0, 0, 0, 0.3);
	font-size: @font-sml;
	line-height: 1.5rem;
	z-index: 9999;

	ul {
		margin: 0;
		padding: 0;
		list-style: none;
	}
}

.pkpDropdown__section {
	margin-left: -0.5rem;
	margin-right: -0.5rem;
	padding-left: 0.5rem;
	padding-right: 0.5rem;

	&:not(:first-child) {
		padding-top: 0.5rem;
	}

	&:not(:last-child) {
		border-bottom: @grid-border;
		padding-bottom: 0.5rem;
	}
}

.pkpDropdown__action {
	display: block;
	padding: 0.25rem 0.5rem;
	max-width: 100%;
	border: none;
	background: transparent;
	line-height: 1.5rem;
	color: @primary;
	text-decoration: none;
	border: 1px solid transparent;
	border-radius: @radius;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;

	&:hover,
	&:focus {
		border-color: @primary;
		outline: 0;
	}

	&[disabled] {
		border-color: transparent;
		color: @text-light;
	}
}

.pkpDropdown__caret {
	content: '';
	position: absolute;
	top: 100%;
	left: 50%;
	margin-top: 10px;
	border-left: 10px solid transparent;
	border-right: 10px solid transparent;
	border-bottom: 10px solid @lift;
	transform: translateX(-50%) translateY(-9px);
	z-index: 9999;
}
</style>
