<template>
	<TableCell :is-row-header="true">
		<div class="flex items-center gap-2">
			<FileTypeIcon
				:mime-type="item.mimeType"
				class="h-6 w-6 flex-none text-heading"
			/>
			<a :href="item.url" class="text-primary hover:underline">
				{{ localize(item.name) }}
			</a>
		</div>
	</TableCell>
</template>

<script setup>
import FileTypeIcon from '@/components/FileTypeIcon/FileTypeIcon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({item: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
