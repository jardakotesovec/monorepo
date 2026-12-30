<template>
	<TableCell :is-row-header="isRowHeader">
		<a :href="getHomepageUrl(item)">{{ localize(item.name) }}</a>
		<Badge v-if="item.isBeingDeleted" :is-warnable="true" class="ms-2">
			{{ t('admin.contexts.isBeingDeleted') }}
		</Badge>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	item: {type: Object, required: true},
	isRowHeader: {type: Boolean, default: false},
	/** `(context) => 'https://…'` */
	getHomepageUrl: {type: Function, required: true},
});

const {t, localize} = useLocalize();
</script>
