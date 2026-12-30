<template>
	<div
		ref="container"
		class="app__notifications"
		role="status"
		aria-live="polite"
		@mousemove="mouse = $event"
		@mouseleave="mouse = null"
	>
		<TransitionGroup name="app__notification" @after-leave="mouse = null">
			<Notification
				v-for="toast in toastStore.toasts"
				:key="toast.key"
				:type="toast.type"
				can-dismiss
				@dismiss="toastStore.dismiss(toast.key)"
			>
				{{ toast.message }}
			</Notification>
		</TransitionGroup>
	</div>
</template>

<script setup>
import {useTemplateRef} from 'vue';
import {useIntervalFn} from '@vueuse/core';
import Notification from '@/components/Notification/Notification.vue';
import {useToastStore} from '@/stores/toastStore';

const SECONDS = 5;

const toastStore = useToastStore();
const container = useTemplateRef('container');
/** The last move over the messages that are there */
let mouse = null;
/** How long each of them was there, by key */
const seconds = {};

/**
 * Looks what is there now: the browser does not tell when the message under the mouse goes away.
 * The next one may appear at the same place, but nobody is reading it until the mouse moves.
 */
const isMouseOver = () =>
	mouse &&
	container.value.contains(
		document.elementFromPoint(mouse.clientX, mouse.clientY),
	);

useIntervalFn(() => {
	// Nobody should lose a message while reading it.
	if (isMouseOver()) {
		return;
	}
	toastStore.toasts.forEach(({key}) => {
		seconds[key] = (seconds[key] ?? 0) + 1;
		if (seconds[key] > SECONDS) {
			toastStore.dismiss(key);
		}
	});
}, 1000);
</script>
