<template>
	<TableCell>
		<input
			type="checkbox"
			:aria-label="item.title"
			:checked="ids.includes(item.id)"
			@change="emit('choose', [item.id], $event.target.checked)"
		/>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

defineProps({
	/** From the API: `{id, title, note}` */
	item: {type: Object, required: true},
	/** Of all that is chosen */
	ids: {type: Array, required: true},
});

const emit = defineEmits([
	/** `(ids, isChosen)` */
	'choose',
]);
</script>
