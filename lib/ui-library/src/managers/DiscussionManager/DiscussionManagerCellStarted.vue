<template>
	<TableCellSelect
		:hidden="!isTask(task)"
		:disabled="!task.can.start"
		:checked="!!task.startedAt"
		:labelled-by="`discussion_name_${task.id} ${columnId}`"
		:confirm-title="question.title"
		:confirm-message="question.message"
		@change="discussionManagerStore.discussionStart({task})"
	/>
</template>

<script setup>
import TableCellSelect from '@/components/Table/TableCellSelect.vue';
import {useDiscussionManagerStore} from './discussionManagerStore.js';
import {getStepQuestion, isTask} from './discussions.js';

defineProps({
	/** From the API */
	task: {type: Object, required: true},
	/** Of the header, which names the box */
	columnId: {type: String, required: true},
});

const discussionManagerStore = useDiscussionManagerStore();
const question = getStepQuestion({type: 'task'}, 'start');
</script>
