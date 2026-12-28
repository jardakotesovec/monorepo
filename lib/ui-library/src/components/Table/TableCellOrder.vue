<template>
	<TableCell>
		<div class="flex items-center justify-center">
			<button
				class="inline-flex items-center justify-center rounded text-primary hover:bg-primary hover:text-on-dark"
				type="button"
				:aria-label="t('common.orderUp', {itemTitle})"
				@click="move('up', $event)"
			>
				<Icon class="h-6 w-6" icon="ChevronUp"></Icon>
			</button>
			<button
				class="inline-flex items-center justify-center rounded text-primary hover:bg-primary hover:text-on-dark"
				type="button"
				:aria-label="t('common.orderDown', {itemTitle})"
				@click="move('down', $event)"
			>
				<Icon class="h-6 w-6" icon="ChevronDown"></Icon>
			</button>
		</div>
	</TableCell>
</template>

<script setup>
import {nextTick} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import Icon from '@/components/Icon/Icon.vue';
import TableCell from './TableCell.vue';

defineProps({
	/** What the item is called, for screen readers */
	itemTitle: {type: String, default: ''},
});

const emit = defineEmits(['up', 'down']);
const {t} = useLocalize();

/** The browser takes the focus from a row that moves, so it is given back. */
async function move(direction, event) {
	const button = event.currentTarget;
	emit(direction);
	await nextTick();
	button.focus();
}
</script>
