<template>
	<TableCell :is-row-header="true">
		<div class="flex items-center gap-x-3">
			<span class="text-base-normal">{{ item.id }}</span>
			<File
				:name="localize(item.name)"
				:mime-type="item.mimeType"
				:url="item.url"
			/>
		</div>
	</TableCell>
</template>

<script setup>
import File from '@/components/File/File.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({item: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
