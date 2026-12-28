<template>
	<PkpButton
		is-secondary
		:is-disabled="isDisabled"
		@click="requestStore[action]()"
	>
		{{ label }}
	</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useAuthorResponseRequestManagerStore} from './authorResponseRequestManagerStore';

defineProps({
	/** The name of a function of the store */
	action: {type: String, required: true},
	label: {type: String, required: true},
	isDisabled: {type: Boolean, default: false},
});

const requestStore = useAuthorResponseRequestManagerStore();
</script>
