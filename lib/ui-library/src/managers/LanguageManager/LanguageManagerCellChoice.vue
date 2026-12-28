<template>
	<TableCell>
		<input
			type="radio"
			class="h-4 w-4 cursor-pointer disabled:cursor-not-allowed"
			:aria-label="getLabel(item)"
			:checked="isOn(item)"
			:disabled="isDisabled(item)"
			@change="change"
		/>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';

/** Chooses one language of the table. */
const props = defineProps({
	item: {type: Object, required: true},
	/** `(item) => true` */
	isOn: {type: Function, required: true},
	isDisabled: {type: Function, default: () => false},
	/** For screen readers */
	getLabel: {type: Function, required: true},
	/** The action of the item that chooses it */
	action: {type: String, required: true},
});

const emit = defineEmits(['action']);

/** It shows what is saved, so it changes with the item and not before. */
function change({target}) {
	target.checked = props.isOn(props.item);
	emit('action', props.action);
}
</script>
