<template>
	<TableCell>
		<Badge :color-variant="variant" size-variant="compact">{{ label }}</Badge>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getStatusLabel} from './subscriptionStatuses.js';

const props = defineProps({
	/** A subscription from the API */
	item: {type: Object, required: true},
});

const {t} = useLocalize();

const isOver = computed(
	() => props.item.status === 'active' && props.item.hasEnded,
);
const label = computed(() =>
	isOver.value
		? t('manager.subscriptions.expired')
		: getStatusLabel(props.item.status),
);
const variant = computed(() => {
	if (isOver.value) {
		return 'default';
	}
	return props.item.status === 'active' ? 'success-bg' : 'attention';
});
</script>
