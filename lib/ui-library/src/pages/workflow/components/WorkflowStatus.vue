<template>
	<div v-if="status.lines.length" class="border border-light p-4">
		<h3 class="mb-2 text-lg-bold text-heading">{{ status.heading }}</h3>
		<ul v-if="status.lines.length > 1" class="list-disc ps-5 text-sm-normal">
			<li v-for="line in status.lines" :key="line">{{ line }}</li>
		</ul>
		<p v-else class="text-sm-normal">{{ status.lines[0] }}</p>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useWorkflowStatus} from '../composables/useWorkflowStatus';

const props = defineProps({
	submission: {type: Object, required: true},
	stage: {type: String, required: true},
	/** The entry of `reviewRounds` */
	reviewRound: {type: Object, default: null},
	/** Is it the last one of this stage? */
	isLastRound: {type: Boolean, default: false},
	isEditorial: {type: Boolean, required: true},
});

const {getStatus} = useWorkflowStatus();
const status = computed(() => getStatus(props));
</script>
