<template>
	<TableCell>
		<StageBubble :extended-stage="getExtendedStage(item)">
			{{ getExtendedStageLabel(item) }}
		</StageBubble>
	</TableCell>
</template>

<script setup>
import StageBubble from '@/components/StageBubble/StageBubble.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useSubmission} from '@/composables/useSubmission';

defineProps({item: {type: Object, required: true}});

const {getExtendedStage, getExtendedStageLabel} = useSubmission();
</script>
