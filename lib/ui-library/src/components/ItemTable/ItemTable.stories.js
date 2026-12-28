import {computed, reactive, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import {useOrdering} from '@/composables/useOrdering';
import ItemTable from './ItemTable.vue';

const items = [
	{id: 1, name: 'Articles', isActive: true},
	{id: 2, name: 'Reviews', isActive: false},
	{id: 3, name: 'Notes in <em>italics</em>', isActive: true},
];

export default {
	title: 'Components/ItemTable',
	component: ItemTable,
	args: {
		label: 'Sections',
		items,
		getItemTitle: ({name}) => name,
		columns: [
			{header: 'Name', props: {getText: ({name}) => name, isHtml: true}},
			{
				header: 'Active',
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isActive}) => isActive,
					getLabel: ({name}) => `Active: ${name}`,
					action: 'toggle',
				},
			},
		],
		getItemActions: () => [
			{label: 'Edit', icon: 'Edit', name: 'edit'},
			{label: 'Delete', icon: 'Cancel', name: 'delete', isWarnable: true},
		],
	},
};

export const Default = {
	render: (args) => ({
		components: {ItemTable, PkpButton},
		setup: () => ({args}),
		template: `
			<ItemTable v-bind="args">
				<template #top-controls><PkpButton>Add</PkpButton></template>
			</ItemTable>
		`,
	}),
};

export const Empty = {args: {items: [], emptyText: 'No sections'}};

/** With `ordering` there is a button that shows arrows instead of the actions. */
export const Ordering = {
	render: (args) => ({
		components: {ItemTable},
		setup() {
			const saved = ref(items);
			const ordering = reactive(
				useOrdering({
					items: computed(() => saved.value),
					onSave: async (ordered) => {
						saved.value = ordered;
					},
				}),
			);
			return {args, ordering};
		},
		template: '<ItemTable v-bind="args" :ordering="ordering" />',
	}),
};
