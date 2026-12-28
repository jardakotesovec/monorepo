<template>
	<PkpButton
		:is-primary="isPrimary"
		:is-link="isLink"
		:is-warnable="isWarnable"
		@click="participantManagerStore[action]()"
	>
		{{ label }}
	</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useParticipantManagerStore} from './participantManagerStore.js';

defineProps({
	label: {type: String, required: true},
	/** The name of a function of the store */
	action: {type: String, required: true},
	isPrimary: {type: Boolean, default: false},
	isLink: {type: Boolean, default: false},
	isWarnable: {type: Boolean, default: false},
});

const participantManagerStore = useParticipantManagerStore();
</script>
