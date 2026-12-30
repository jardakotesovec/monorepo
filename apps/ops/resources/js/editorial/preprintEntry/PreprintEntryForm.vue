<template>
	<PublicationForm
		id="preprintEntry"
		:submission="submission"
		:publication="publication"
		:build="buildPreprintEntryForm"
	/>
</template>

<script setup>
import PublicationForm from '@/pages/workflow/publication/PublicationForm.vue';
import {buildPreprintEntryForm} from './preprintEntryForm.js';

defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});
</script>
