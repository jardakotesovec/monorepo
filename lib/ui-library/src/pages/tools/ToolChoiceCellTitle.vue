<template>
	<TableCell>
		<!-- In a window of its own, so that what is chosen here is not lost -->
		<router-link
			v-if="isSubmission"
			class="text-primary hover:underline"
			target="_blank"
			:to="{
				name: 'dashboard.editorial',
				query: {workflowSubmissionId: item.id},
			}"
		>
			{{ item.title }}
		</router-link>
		<template v-else>{{ item.title }}</template>
		<template v-if="item.note">{{ ` · ${item.note}` }}</template>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({
	/** From the API: `{id, title, note}` */
	item: {type: Object, required: true},
	/** Whether the title leads to the workflow */
	isSubmission: {type: Boolean, default: false},
});
</script>
