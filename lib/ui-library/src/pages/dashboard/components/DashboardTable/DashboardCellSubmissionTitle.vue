<template>
	<TableCell
		:id="`submission-title-${item.id}`"
		class="max-w-[25em]"
		is-row-header
	>
		<div dir="auto" class="truncate">
			<template v-if="item.authorsShort">
				<span class="text-base-bold">{{ item.authorsShort }}</span>
				—
			</template>
			<span
				v-strip-unsafe-html="item.title"
				dir="auto"
				class="text-base-normal"
			></span>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({item: {type: Object, required: true}});
</script>
