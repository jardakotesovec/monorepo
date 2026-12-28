<template>
	<div class="flex min-w-0 items-center gap-x-2">
		<FileTypeIcon
			:mime-type="mimeType"
			:document-type="documentType"
			class="h-6 w-6 flex-none text-heading"
		/>
		<span v-if="fileId" class="file__id">
			{{ fileId }}
		</span>
		<span dir="auto" class="truncate text-lg-normal text-default">
			<a v-if="url" class="hover:underline" :href="url" target="_blank">
				{{ name }}
			</a>
			<template v-else>
				{{ name }}
			</template>
		</span>
	</div>
</template>

<script setup>
import FileTypeIcon from '@/components/FileTypeIcon/FileTypeIcon.vue';

defineProps({
	name: {type: String, required: true},
	/** What the API says about the file, e.g. `application/pdf`. It decides about the picture. */
	mimeType: {type: String, default: null},
	/** Instead of `mimeType`, e.g. `pdf`. See FileTypeIcon/documentTypes.js */
	documentType: {type: String, default: null},
	/** Is shown before the name */
	fileId: {type: Number, default: null},
	/** Where the file can be downloaded */
	url: {type: String, default: ''},
});
</script>
