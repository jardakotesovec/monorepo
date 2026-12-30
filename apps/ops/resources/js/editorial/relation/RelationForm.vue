<template>
	<PublicationForm
		id="relation"
		:submission="submission"
		:publication="publication"
		:build="buildRelationForm"
	/>
</template>

<script setup>
import PublicationForm from '@/pages/workflow/publication/PublicationForm.vue';
import {buildRelationForm} from './relationForm.js';

defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});
</script>
