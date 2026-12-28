<template>
	<div class="panel" :class="stack ? 'panel--stack' : 'panel--wide'">
		<slot />
	</div>
</template>

<script setup>
defineProps({
	/** The header stands above the content, not beside it. */
	stack: Boolean,
});
</script>

<style lang="less">
@import '../../styles/_import';

.panel {
	background: @lift;
	border: @bg-border-light;
	border-radius: @radius;
}
</style>
