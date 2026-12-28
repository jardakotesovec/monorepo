<template>
	<Icon :icon="icon" />
</template>

<script setup>
import {computed} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {documentTypeIcons, getDocumentType} from './documentTypes.js';

const props = defineProps({
	/** What the API says about a file, e.g. `application/pdf` */
	mimeType: {type: String, default: null},
	/** Instead of `mimeType`, e.g. `pdf`. See documentTypes.js */
	documentType: {type: String, default: null},
});

const icon = computed(
	() =>
		documentTypeIcons[props.documentType ?? getDocumentType(props.mimeType)] ??
		documentTypeIcons.default,
);
</script>
