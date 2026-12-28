<template>
	<TableCellSelect
		:disabled="!task.can[step]"
		:checked="step === 'reopen'"
		:labelled-by="`discussion_name_${task.id} ${columnId}`"
		:confirm-title="question.title"
		:confirm-message="question.message"
		@change="
			step === 'reopen'
				? discussionManagerStore.discussionReopen({task})
				: discussionManagerStore.discussionClose({task})
		"
	/>
</template>

<script setup>
import {computed} from 'vue';
import TableCellSelect from '@/components/Table/TableCellSelect.vue';
import {useDiscussionManagerStore} from './discussionManagerStore.js';
import {getStepQuestion} from './discussions.js';

const props = defineProps({
	/** From the API */
	task: {type: Object, required: true},
	/** Of the header, which names the box */
	columnId: {type: String, required: true},
});

const discussionManagerStore = useDiscussionManagerStore();

/** A task that nobody has begun can be closed, too. */
const step = computed(() =>
	props.task.status === 'closed' ? 'reopen' : 'close',
);
const question = computed(() => getStepQuestion(props.task, step.value));
</script>
