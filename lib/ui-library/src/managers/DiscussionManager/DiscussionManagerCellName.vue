<template>
	<TableCell class="max-w-[40em]">
		<div
			class="flex flex-col items-start py-2 text-start [overflow-wrap:anywhere]"
		>
			<span class="flex gap-x-2 text-base-normal">
				<Icon :icon="isTask(task) ? 'Task' : 'Discussion'" class="h-4 w-4" />
				{{ isTask(task) ? t('submission.query.task') : t('discussion.name') }}
			</span>
			<PkpButton
				is-link
				class="-ms-3"
				@click="discussionManagerStore.discussionView({task})"
			>
				<span
					:id="`discussion_name_${task.id}`"
					class="block text-wrap text-start"
				>
					{{ task.title }}
				</span>
			</PkpButton>
			<span>{{ owner.label }}: {{ owner.name }}</span>
		</div>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDiscussionManagerStore} from './discussionManagerStore.js';
import {isTask} from './discussions.js';

const props = defineProps({
	/** From the API */
	task: {type: Object, required: true},
});

const {t} = useLocalize();
const discussionManagerStore = useDiscussionManagerStore();

const owner = computed(() => {
	const {participants, responsibleId, creator} = props.task;

	return isTask(props.task)
		? {
				label: t('task.owner'),
				name: participants.find(({id}) => id === responsibleId)?.username,
			}
		: {
				label: t('common.createdBy'),
				name: creator?.username ?? t('mailable.system').toLowerCase(),
			};
});
</script>
