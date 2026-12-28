<template>
	<!-- The key: each list starts anew, with its own address and columns. -->
	<DashboardList :key="list" :list="list" />
</template>

<script setup>
import DashboardList from './DashboardList.vue';

defineProps({
	/** Whose submissions: those an editor works on, those to review or the own ones. */
	list: {
		type: String,
		required: true,
		validator: (list) =>
			['editorial', 'reviewAssignments', 'mySubmissions'].includes(list),
	},
});
</script>
