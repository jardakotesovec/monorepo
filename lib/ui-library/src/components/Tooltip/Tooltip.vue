<template>
	<button
		v-tooltip="{
			content,
			theme: 'pkp-tooltip',
			html: true,
		}"
		type="button"
		class="tooltipButton"
	>
		<Icon
			:icon="isPrimary ? 'UsefulTipsPrimary' : 'UsefulTips'"
			:class="[
				iconSize === 'small' ? 'h-3 w-3' : 'h-4 w-4',
				{'text-primary': isPrimary},
			]"
		/>
		<span v-if="label" class="-screenReader">{{ label }}</span>
	</button>
</template>

<script setup>
import {computed} from 'vue';
import 'floating-vue/dist/style.css';
import Icon from '@/components/Icon/Icon.vue';
import {sanitizeHtml} from '@/directives/stripUnsafeHtml';

const props = defineProps({
	/** HTML */
	tooltip: {type: String, required: true},
	/** For screen readers: what it is about, such as "Tooltip for subtitle" */
	label: {type: String, required: true},
	/** `medium` or `small` */
	iconSize: {
		type: String,
		default: 'medium',
		validator: (size) => ['medium', 'small'].includes(size),
	},
	/** In the main color */
	isPrimary: Boolean,
});

const content = computed(() => sanitizeHtml(props.tooltip));
</script>

<style lang="less">
@import '../../styles/_import';

.tooltip {
	z-index: 9999; // Raise above modals
}

.tooltipButton {
	display: inline-block;
	border: none;
	padding: 0 0.25em;
	background: transparent;
	cursor: pointer;
}
/* Override default styling */
.v-popper--theme-tooltip.v-popper--theme-pkp-tooltip {
	.v-popper__inner {
		padding: 0.7em;
		max-width: 320px;
		font-size: 12px;
		line-height: 16px;

		a {
			color: #fff;
		}
	}
}
</style>
