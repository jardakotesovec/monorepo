<template>
	<DialogRoot :open="open" @update:open="handleRootClose">
		<DialogPortal>
			<div v-bind="$attrs">
				<DialogOverlay class="DialogOverlay fixed inset-0 z-10 bg-blur" />
				<slot />
			</div>
		</DialogPortal>
	</DialogRoot>
</template>

<script setup>
import {ref, provide} from 'vue';

import {DialogRoot, DialogPortal, DialogOverlay} from 'reka-ui';
import {useModalStore} from '@/stores/modalStore';

const props = defineProps({
	open: {
		type: Boolean,
		required: true,
	},
	modalLevel: {
		type: Number,
		required: false,
		default: 0,
	},
});

const emit = defineEmits(['close']);

const modalStore = useModalStore();
function markDataChanged() {
	modalStore.markModalDataChanged(props.modalLevel);
}

const closeCallbacks = ref([]);
function registerCloseCallback(callback) {
	closeCallbacks.value.push(callback);

	// return an unregister function
	return () => {
		const index = closeCallbacks.value.indexOf(callback);
		if (index !== -1) {
			closeCallbacks.value.splice(index, 1);
		}
	};
}

function handleRootClose(opened) {
	// While it closes, a click beside it would close it a second time.
	if (!opened && props.open) {
		handleClose();
	}
}

function handleClose(data) {
	// The first one that refuses asks the user.
	if (closeCallbacks.value.every((callback) => callback())) {
		emit('close', data);
	}
}

provide('closeModal', handleClose);
provide('registerCloseCallback', registerCloseCallback);
provide('markDataChanged', markDataChanged);
provide('modalLevel', ref(props.modalLevel));
</script>

<style scoped>
@keyframes sideModalFadeIn {
	from {
		opacity: 0;
	}
	to {
		opacity: 1;
	}
}

@keyframes sideModalFadeOut {
	from {
		opacity: 1;
	}
	to {
		opacity: 0;
	}
}

.DialogOverlay[data-state='open'] {
	animation: sideModalFadeIn 300ms ease-out;
}

.DialogOverlay[data-state='closed'] {
	animation: sideModalFadeOut 300ms ease-in;
}
</style>
