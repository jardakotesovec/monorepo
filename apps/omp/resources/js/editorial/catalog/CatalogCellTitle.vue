<template>
	<TableCell :is-row-header="isRowHeader">
		<div class="flex items-center gap-x-3">
			<span class="text-base-normal">{{ item.id }}</span>
			<img
				v-if="item.coverImage"
				:src="item.coverImage.url"
				alt=""
				class="max-h-12 max-w-12"
			/>
			<div>
				<div v-strip-unsafe-html="localize(item.title)" dir="auto"></div>
				<div class="text-base-normal">{{ item.authorsShort }}</div>
			</div>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** From the API, `catalog` */
	item: {type: Object, required: true},
	isRowHeader: {type: Boolean, default: false},
});

const {localize} = useLocalize();
</script>
