<template>
	<div class="orderer">
		<span v-if="isDraggable" class="orderer__dragDrop" aria-hidden="true">
			<Icon icon="Sort" class="h-5 w-5" />
		</span>
		<button ref="upButton" class="orderer__up" @click.prevent="up">
			<Icon icon="ChevronUp" class="h-5 w-5" />
			<span class="-screenReader">
				{{ t('common.orderUp', {itemTitle}) }}
			</span>
		</button>
		<button ref="downButton" class="orderer__down" @click.prevent="down">
			<Icon icon="ChevronDown" class="h-5 w-5" />
			<span class="-screenReader">
				{{ t('common.orderDown', {itemTitle}) }}
			</span>
		</button>
	</div>
</template>

<script setup>
import {nextTick, useTemplateRef} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	/** Comes with the events */
	itemId: {type: [String, Number, Boolean], default: undefined},
	/** For the labels of the buttons */
	itemTitle: {type: String, default: ''},
	/** Shows that it can also be moved with the mouse */
	isDraggable: {type: Boolean, default: true},
});
const emit = defineEmits([
	/** With the `itemId` */
	'up',
	/** With the `itemId` */
	'down',
]);
const {t} = useLocalize();

const upButton = useTemplateRef('upButton');
const downButton = useTemplateRef('downButton');

/** The item is somewhere else now, and the focus goes with it. */
async function up() {
	emit('up', props.itemId);
	await nextTick();
	upButton.value?.focus();
}

async function down() {
	emit('down', props.itemId);
	await nextTick();
	downButton.value?.focus();
}
</script>

<style lang="less">
@import '../../styles/_import';

.orderer__dragDrop,
.orderer__up,
.orderer__down {
	position: absolute;
	top: 0;
	inset-inline-start: 0;
	width: 3rem;
	height: 100%;
	background: transparent;
	border: none;

	&:focus {
		outline: 0;
	}

	span {
		position: absolute;
		top: 50%;
		left: 50%;
		transform: translate(-50%, -50%);
	}
}

.orderer__dragDrop {
	color: @primary;
	border-inline-end: @grid-border;
	cursor: move;
}

.orderer__up,
.orderer__down {
	inset-inline-start: auto;
	inset-inline-end: 0;
	color: @text-light;
	border-inline-start: @grid-border;
	cursor: pointer;

	&:hover {
		color: @primary;
		box-shadow: 0 2px 0 @primary;
	}

	&:focus {
		background: @bg-light;
	}
}

.orderer__up {
	inset-inline-end: 3rem;
}
</style>
