<template>
	<TableCell :is-row-header="isRowHeader">
		<a
			class="text-default hover:text-primary hover:underline"
			:href="item.url"
			target="_blank"
			rel="noopener"
		>
			<strong v-if="item.authorsShort" dir="auto">
				{{ item.authorsShort }}
			</strong>
			{{ ' ' }}
			<span v-strip-unsafe-html="getHtml(item)" dir="auto"></span>
		</a>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

/** What was opened, with the address where readers find it */
defineProps({
	/** With `url`, maybe `authorsShort` */
	item: {type: Object, required: true},
	getHtml: {type: Function, required: true},
	isRowHeader: {type: Boolean, default: false},
});
</script>
