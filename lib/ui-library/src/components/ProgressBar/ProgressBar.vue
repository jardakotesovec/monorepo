<template>
	<div class="progressBar">
		<div
			class="progressBar__progress"
			:style="{width: `${((value / max) * 100).toFixed(0)}%`}"
			:aria-valuenow="value"
			:aria-valuemin="min"
			:aria-valuemax="max"
			role="progressbar"
		/>
	</div>
</template>

<script setup>
defineProps({
	value: {type: Number, required: true},
	min: {type: Number, default: 0},
	max: {type: Number, default: 100},
});
</script>

<style lang="less">
@import '../../styles/_import';

@keyframes progressBar {
	0% {
		background: @primary;
	}
	50% {
		background: @primary-lift;
	}
	100% {
		background: @primary;
	}
}

.progressBar {
	position: relative;
	display: block;
	height: 0.5rem;
	background: @bg;
	border-radius: 0.25rem;
	overflow: hidden; // apply border-radius to progress bar
}

.progressBar__progress {
	position: absolute;
	top: 0;
	display: block;
	height: 0.5rem;
	background: @primary;
	transition: 0.2s all;
	animation: progressBar 2s infinite;
}
</style>
