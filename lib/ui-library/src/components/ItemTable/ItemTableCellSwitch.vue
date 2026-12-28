<template>
	<TableCell>
		<span :id="labelId" class="sr-only">{{ getLabel(item) }}</span>
		<Checkbox
			:checked="isOn(item)"
			:labelled-by="labelId"
			:disabled="isDisabled(item)"
			@change="change"
		/>
	</TableCell>
</template>

<script setup>
import {useId} from 'vue';
import Checkbox from '@/components/Checkbox/Checkbox.vue';
import TableCell from '@/components/Table/TableCell.vue';

const props = defineProps({
	item: {type: Object, required: true},
	/** `(item) => true` */
	isOn: {type: Function, required: true},
	isDisabled: {type: Function, default: () => false},
	/** What it switches, for screen readers */
	getLabel: {type: Function, required: true},
	/** The action of the item that switches it */
	action: {type: String, required: true},
});

const emit = defineEmits(['action']);
const labelId = useId();

/** It shows the state that is saved, so it changes with the item and not before. */
function change({target}) {
	target.checked = props.isOn(props.item);
	emit('action', props.action);
}
</script>
