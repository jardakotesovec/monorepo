<template>
	<div class="flex max-w-sm items-center gap-x-2 break-words">
		<div v-if="text">{{ text }}</div>
		<PkpButton
			v-if="actionName"
			size-variant="compact"
			:aria-describedby="`submission-title-${submission.id}`"
			@click="store.runAction(actionName, {submission, ...actionArgs})"
		>
			{{ actionLabel }}
		</PkpButton>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useDashboardPageStore} from '../dashboardPageStore';

defineProps({
	submission: {type: Object, required: true},
	text: {type: String, default: null},
	actionLabel: {type: String, default: null},
	/** See submissionActions.js */
	actionName: {type: String, default: null},
	/** What the action needs besides the submission */
	actionArgs: {type: Object, default: null},
});

const store = useDashboardPageStore();
</script>
