<template>
	<TableCell :is-row-header="true">
		<File
			:name="localize(item.name)"
			:mime-type="item.mimeType"
			:url="item.url"
		/>
	</TableCell>
</template>

<script setup>
import File from '@/components/File/File.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({item: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
