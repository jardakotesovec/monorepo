<template>
	<PublicationForm
		id="catalogEntry"
		:submission="submission"
		:publication="publication"
		:build="buildCatalogEntryForm"
	/>
</template>

<script setup>
import PublicationForm from '@/pages/workflow/publication/PublicationForm.vue';
import {buildCatalogEntryForm} from './catalogEntryForm.js';

defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});
</script>
