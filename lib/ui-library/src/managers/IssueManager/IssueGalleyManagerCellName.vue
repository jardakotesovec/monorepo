<template>
	<TableCell is-row-header>
		{{ item.label }}
		<div v-if="item.file" class="text-sm-normal">
			<a
				class="text-primary hover:underline"
				:href="url"
				target="_blank"
				rel="noopener"
			>
				{{ item.file.name }}
			</a>
			<span class="ms-2 text-secondary">
				{{ formatFileSize(item.file.size) }}
			</span>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useUrl} from '@/composables/useUrl';
import {formatFileSize} from '@/utils/fileUtils';

const props = defineProps({
	/** A galley of an issue from the API */
	item: {type: Object, required: true},
	/** Of the list of galleys in the API */
	path: {type: String, required: true},
});

const {apiUrl: url} = useUrl(`${props.path}/${props.item.id}/content`);
</script>
