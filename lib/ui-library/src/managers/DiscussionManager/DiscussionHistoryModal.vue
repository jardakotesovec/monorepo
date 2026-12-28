<template>
	<SideModalBody>
		<template #title>{{ t('common.history') }}</template>
		<template #description>{{ task.title }}</template>
		<SideModalLayoutBasic>
			<ActivityManager
				:submission="submission"
				:path="`submissions/${submission.id}/tasks/${task.id}/activity`"
				:present="overdue"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import ActivityManager from '@/managers/ActivityManager/ActivityManager.vue';

const props = defineProps({
	submission: {type: Object, required: true},
	task: {type: Object, required: true},
});

const {t} = useLocalize();

const overdue = props.task.isOverdue
	? [
			{
				kind: 'state',
				id: 'overdue',
				occurredAt: props.task.dueDate,
				text: t('submission.event.task.overdue'),
			},
		]
	: [];
</script>
