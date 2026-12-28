<template>
	<Teleport to="body">
		<div
			v-if="progressStore.isFullScreenSpinner"
			class="pkpSpinnerFullScreen pointer-events-auto fixed inset-0 z-50 flex items-center justify-center bg-default bg-opacity-75"
			@pointerdown.stop
		>
			<Spinner size-variant="big" />
		</div>
	</Teleport>
</template>

<script setup>
import {onBeforeUnmount, watch} from 'vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useProgressStore} from '@/stores/progressStore';

/** Lies over the page, and over what is open on it, while nobody should work with it. */
const progressStore = useProgressStore();

/**
 * The keyboard would still reach what is below. The focus stays where it is,
 * as the page needs it again in a moment. Keys of the browser itself work.
 */
function hold(event) {
	const isForBrowser = event.ctrlKey || event.metaKey || event.altKey;
	if (event.isTrusted && !(event.type === 'keydown' && isForBrowser)) {
		event.preventDefault();
		event.stopImmediatePropagation();
	}
}

const held = ['keydown', 'click'];
function release() {
	held.forEach((type) => window.removeEventListener(type, hold, true));
}
watch(
	() => progressStore.isFullScreenSpinner,
	(isBlocked) =>
		isBlocked
			? held.forEach((type) => window.addEventListener(type, hold, true))
			: release(),
	{immediate: true, flush: 'sync'},
);
onBeforeUnmount(release);
</script>

<style>
@keyframes pkpSpinnerFullScreenAppear {
	from {
		opacity: 0;
	}
	to {
		opacity: 1;
	}
}

/*
 * It keeps clicks away from the first moment, but is seen only after the side
 * modal has slid out. A fast answer comes before that, and nothing flickers.
 */
.pkpSpinnerFullScreen {
	animation: pkpSpinnerFullScreenAppear 150ms ease-out 450ms backwards;
}
</style>
