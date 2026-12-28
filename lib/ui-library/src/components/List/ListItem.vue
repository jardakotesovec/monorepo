<template>
	<li class="listItem" :class="{'listItem--hasLabel': $slots.value}">
		<span v-if="$slots.value" class="listItem__value">
			<slot name="value"></slot>
		</span>
		<span class="listItem__label">
			<slot></slot>
		</span>
	</li>
</template>

<style lang="less">
@import '../../styles/_import';

.listItem {
	position: relative;
	padding: 1em;
	border-bottom: @grid-border;
	font-size: @font-sml;
	line-height: 1.5em;

	&:last-child {
		border-bottom: none;
	}
}

.listItem--hasLabel {
	padding-inline-start: 6.5em;

	&:before {
		content: '';
		position: absolute;
		top: 0;
		inset-inline-start: 5.5em;
		width: 0;
		height: 100%;
		border-inline-end: @grid-border;
	}
}

.listItem__value {
	position: absolute;
	top: 50%;
	inset-inline-start: 1em;
	transform: translateY(-50%);
	width: 4.5em;
}
</style>
