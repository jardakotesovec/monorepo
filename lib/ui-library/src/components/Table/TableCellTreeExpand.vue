<template>
	<TableCell>
		<div
			class="flex justify-center"
			:style="{'padding-inline-end': `${depth + 0.5}rem`}"
		>
			<button
				v-if="isDisplayed"
				data-cy="category-manager-toggle-sub-categories"
				:aria-expanded="isExpanded"
				@click="emit('toggle')"
			>
				<Icon
					class="h-6 w-6 text-primary"
					:icon="isExpanded ? 'Dropup' : 'Dropdown'"
					:aria-hidden="true"
				/>
				<span class="sr-only">{{ toggleText }}</span>
			</button>
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import Icon from '@/components/Icon/Icon.vue';
import {computed} from 'vue';
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();

const props = defineProps({
	isDisplayed: {type: Boolean, default: false},
	isExpanded: {type: Boolean, default: false},
	expandLabel: {
		type: String,
		required: false,
		// default is handled in computed property to be able to reference `t`
		default: () => null,
	},
	collapseLabel: {
		type: String,
		required: false,
		// default is handled in computed property to be able to reference `t`
		default: () => null,
	},
	depth: {type: Number, default: 0},
});

const emit = defineEmits(['toggle']);

const toggleText = computed(() =>
	props.isExpanded
		? props.collapseLabel || t('list.collapse')
		: props.expandLabel || t('list.expand'),
);
</script>
