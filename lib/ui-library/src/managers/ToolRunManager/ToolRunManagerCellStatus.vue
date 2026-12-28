<template>
	<TableCell>
		<Badge :color-variant="VARIANTS[item.status]" size-variant="compact">
			{{ getStatusLabel(item.status) }}
		</Badge>
		<span v-if="item.progress?.total" class="ms-2">
			{{ item.progress.done }} / {{ item.progress.total }}
		</span>
		<p v-if="item.isOverdue" class="mt-1">
			{{ t('manager.importExport.status.overdue') }}
		</p>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getStatusLabel} from './toolRunStatuses.js';

defineProps({
	/** A run from the API */
	item: {type: Object, required: true},
});

const {t} = useLocalize();

const VARIANTS = {
	waiting: 'default',
	running: 'primary',
	done: 'success-bg',
	failed: 'negative-bg',
};
</script>
