<template>
	<PkpButton
		:element="href ? 'a' : 'button'"
		:href="href"
		:is-primary="isPrimary"
		:is-secondary="isSecondary"
		:is-warnable="isWarnable"
		:is-disabled="!href && !store.hasAction(action)"
		@click="href || store.runAction(action, actionArgs)"
	>
		{{ label }}
	</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useWorkflowStore} from '../workflowStore';

defineProps({
	label: {type: String, required: true},
	/** See submissionActions.js */
	action: {type: String, default: ''},
	actionArgs: {type: [Object, String], default: undefined},
	/** Instead of an action: another page. */
	href: {type: String, default: undefined},
	isPrimary: {type: Boolean, default: false},
	isSecondary: {type: Boolean, default: false},
	isWarnable: {type: Boolean, default: false},
});

const store = useWorkflowStore();
</script>
