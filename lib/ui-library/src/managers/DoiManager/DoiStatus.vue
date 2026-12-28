<template>
	<Badge
		:is-primary="['registered', 'submitted'].includes(status)"
		:is-warnable="['error', 'stale'].includes(status)"
	>
		{{ getStatusLabel(status) }}
	</Badge>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import {getStatusLabel} from './doiStatuses.js';

defineProps({
	/** Of a DOI in the API, or from getStatus() */
	status: {type: String, required: true},
});
</script>
