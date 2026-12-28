<template>
	<TableCell class="max-w-[25em]" :is-row-header="isRowHeader">
		<div dir="auto" class="truncate">
			<span class="me-1">{{ item.publication.submissionId }}.</span>
			<span class="font-bold">{{ item.publication.authorsShort }}</span>
			<span>{{ t('common.semicolonListSeparator') }}</span>
			<span
				v-strip-unsafe-html="localize(item.publication.title)"
				dir="auto"
			></span>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	item: {type: Object, required: true},
	isRowHeader: {type: Boolean, default: false},
});

const {t, localize} = useLocalize();
</script>
