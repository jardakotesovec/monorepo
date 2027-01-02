<template>
	<TableCell :is-row-header="isRowHeader">
		<template v-if="item.remoteUrl">
			<a :href="item.remoteUrl" target="_blank">{{ localize(item.name) }}</a>
			<div class="text-sm-normal text-secondary">
				{{ t('grid.remotelyHostedItem') }}
			</div>
		</template>
		<template v-else>{{ localize(item.name) }}</template>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** A format from the API */
	item: {type: Object, required: true},
	isRowHeader: {type: Boolean, default: false},
});

const {t, localize} = useLocalize();
</script>
