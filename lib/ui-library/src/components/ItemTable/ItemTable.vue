<template>
	<PkpTable
		:show-spinner="isLoading"
		:sort-descriptor="sortDescriptor"
		@sort="(column) => emit('sort', column)"
	>
		<template #label>
			<h3>{{ label }}</h3>
		</template>
		<template v-if="description" #description>{{ description }}</template>
		<template v-if="slots['top-controls'] || canOrder" #top-controls>
			<div class="flex flex-wrap items-center justify-end gap-2">
				<template v-if="ordering?.sortingEnabled">
					<PkpButton :is-disabled="isSavingOrder" @click="saveOrder">
						{{ t('grid.action.saveOrdering') }}
					</PkpButton>
					<PkpButton
						is-warnable
						:is-disabled="isSavingOrder"
						@click="ordering.cancelSorting"
					>
						{{ t('grid.action.cancelOrdering') }}
					</PkpButton>
				</template>
				<template v-else>
					<PkpButton v-if="canOrder" @click="ordering.startSorting">
						{{ t('grid.action.order') }}
					</PkpButton>
					<slot name="top-controls" />
				</template>
			</div>
		</template>
		<TableHeader>
			<TableColumn
				v-for="(column, i) in columns"
				:id="column.sortedBy"
				:key="i"
				:allows-sorting="!!column.sortedBy"
			>
				<span :class="{'sr-only': column.headerSrOnly}">
					{{ column.header }}
				</span>
			</TableColumn>
			<TableColumn v-if="getItemActions || ordering?.sortingEnabled">
				<span class="sr-only">
					{{
						ordering?.sortingEnabled
							? t('grid.action.order')
							: t('common.moreActions')
					}}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody :empty-text="isLoading ? t('common.loading') : emptyText">
			<TableRow v-for="item in shownItems" :key="item[itemKey]">
				<component
					:is="cellOf(column)"
					v-for="(column, i) in columns"
					:key="i"
					:item="item"
					:is-row-header="i === headIndex"
					v-bind="column.props"
					@action="(name) => emit('action', name, item)"
				/>
				<TableCellOrder
					v-if="ordering?.sortingEnabled"
					:item-title="titleOf(item)"
					@up="ordering.moveUp(item[itemKey])"
					@down="ordering.moveDown(item[itemKey])"
				/>
				<TableCell v-else-if="getItemActions">
					<div class="flex justify-end">
						<DropdownActions
							v-if="getItemActions(item).length"
							:label="
								[t('common.moreActions'), titleOf(item)]
									.filter(Boolean)
									.join(': ')
							"
							button-variant="ellipsis"
							:actions="getItemActions(item)"
							@action="(name) => emit('action', name, item)"
						/>
					</div>
				</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
	<TablePagination
		v-if="pagination?.pageCount > 1"
		:pagination="pagination"
		@set-page="(page) => emit('set-page', page)"
	/>
</template>

<script setup>
import {computed, ref, useSlots} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import PkpButton from '@/components/Button/Button.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableCellOrder from '@/components/Table/TableCellOrder.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TablePagination from '@/components/Table/TablePagination.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import ItemTableCellSwitch from './ItemTableCellSwitch.vue';
import ItemTableCellText from './ItemTableCellText.vue';

const props = defineProps({
	label: {type: String, required: true},
	description: {type: String, default: ''},
	items: {type: Array, required: true},
	/** The property that identifies an item */
	itemKey: {type: String, default: 'id'},
	/** What an item is called, for screen readers. Otherwise it is the text of the first column. */
	getItemTitle: {type: Function, default: undefined},
	/**
	 * `{header, headerSrOnly, isRowHeader, sortedBy, component, props}`. The first column is the head of its row, or the one with `isRowHeader`. With `sortedBy`, a name for `sortDescriptor`, a click on the header sorts. The component is a cell that gets the `item`:
	 * `ItemTableCellSwitch`, one of `cells`, or without a name ItemTableCellText with `props.getText`.
	 */
	columns: {type: Array, required: true},
	/** The components of cells that columns name, by name. Others are registered globally, e.g. by plugins. */
	cells: {type: Object, default: () => ({})},
	/** `(item) => [{name, label, icon, isWarnable}]`, for DropdownActions */
	getItemActions: {type: Function, default: null},
	/** From useOrdering(), as `reactive()`: a button to change the order */
	ordering: {type: Object, default: null},
	/** The column by which the items are sorted: `{column, direction: 'ascending'|'descending'}` */
	sortDescriptor: {type: Object, default: null},
	/** From useFetchPaginated() */
	pagination: {type: Object, default: null},
	isLoading: {type: Boolean, default: false},
	emptyText: {type: String, default: ''},
});

const emit = defineEmits([
	/** An action of an item was chosen, in its menu or in a cell: `(name, item)` */
	'action',
	'set-page',
	/** With the name of the column to sort by, or to turn around */
	'sort',
]);

const slots = useSlots();
const {t} = useLocalize();

const titleOf = (item) =>
	(props.getItemTitle ?? props.columns[0]?.props?.getText)?.(item) ?? '';

const shownItems = computed(() => props.ordering?.items ?? props.items);
const canOrder = computed(() => props.ordering && props.items.length > 1);

const headIndex = computed(() =>
	Math.max(
		props.columns.findIndex(({isRowHeader}) => isRowHeader),
		0,
	),
);

const commonCells = {ItemTableCellText, ItemTableCellSwitch};
function cellOf({component = 'ItemTableCellText'}) {
	return props.cells[component] ?? commonCells[component] ?? component;
}

const isSavingOrder = ref(false);
async function saveOrder() {
	isSavingOrder.value = true;
	await props.ordering.saveSorting();
	isSavingOrder.value = false;
}
</script>
