<template>
	<PkpButton
		:is-primary="isPrimary"
		:is-link="isLink"
		:is-warnable="isWarnable"
		@click="discussionManagerStore[action]()"
	>
		{{ label }}
	</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useDiscussionManagerStore} from './discussionManagerStore.js';

defineProps({
	label: {type: String, required: true},
	/** The name of a function of the store */
	action: {type: String, required: true},
	isPrimary: {type: Boolean, default: false},
	isLink: {type: Boolean, default: false},
	isWarnable: {type: Boolean, default: false},
});

const discussionManagerStore = useDiscussionManagerStore();
</script>
