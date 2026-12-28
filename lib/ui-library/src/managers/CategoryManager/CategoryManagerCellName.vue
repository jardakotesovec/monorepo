<template>
	<TableCell>
		<span
			:class="{'font-bold': depth <= 2}"
			:style="{'padding-inline-start': `${depth - 0.9}rem`}"
		>
			{{ localize(category.title) }}
		</span>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

const {localize} = useLocalize();

defineProps({
	category: {type: Object, required: true},
	depth: {type: Number, default: 0},
});
</script>
