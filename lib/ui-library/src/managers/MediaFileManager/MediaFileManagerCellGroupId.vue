<template>
	<TableCell is-row-header :rowspan="files.length" class="align-top">
		<div class="flex items-center gap-2">
			<FileTypeIcon
				:mime-type="files[0].mimeType"
				class="h-6 w-6 text-heading"
			/>
			<ul class="text-base-normal">
				<li v-for="{id} in files" :key="id">{{ id }}</li>
			</ul>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import FileTypeIcon from '@/components/FileTypeIcon/FileTypeIcon.vue';

defineProps({
	/** Those that belong together. The cell spans their rows. */
	files: {type: Array, required: true},
});
</script>
