<template>
	<div class="bg-secondary">
		<div
			v-if="slots.label || slots.description || slots['top-controls']"
			class="flex justify-between gap-2 border-x border-t border-light bg-secondary p-4 max-sm:flex-wrap"
		>
			<div v-if="slots.label || slots.description">
				<div class="flex">
					<div
						v-if="slots.label"
						:id="labelId"
						class="text-lg-bold text-heading"
					>
						<slot name="label" />
					</div>
					<Spinner class="ms-2" :class="showSpinner ? '' : 'invisible'" />
				</div>

				<div
					v-if="slots.description"
					:id="descriptionId"
					class="text-sm-normal"
				>
					<slot name="description" />
				</div>
			</div>
			<div
				v-if="slots['top-controls']"
				class="flex-shrink-0 max-sm:min-w-0 max-sm:flex-shrink max-sm:[&>div]:flex-wrap"
			>
				<slot name="top-controls" />
			</div>
		</div>
		<div class="max-sm:relative max-sm:overflow-x-auto">
			<table
				class="w-full border-separate border-spacing-0"
				:aria-label="ariaLabel"
				:aria-labelledby="labelledBy ?? (slots.label ? labelId : null)"
				:aria-describedby="
					describedBy ?? (slots.description ? descriptionId : null)
				"
			>
				<slot />
			</table>
		</div>
		<div
			v-if="slots['bottom-controls']"
			class="flex justify-between border-x border-b border-light px-3 py-2"
			:class="{'bg-tertiary': isFooterDarker}"
		>
			<slot name="bottom-controls" />
		</div>
	</div>
</template>

<script setup>
import {computed, provide, ref, toRefs, useId, useSlots} from 'vue';
import Spinner from '@/components/Spinner/Spinner.vue';

const emit = defineEmits([
	/**
	 * (columnId) => applySort(columnId), columnId is passed to TableColumn as id
	 */
	'sort',
]);

function onSort(columnId) {
	emit('sort', columnId);
}

const props = defineProps({
	/** Table description for screen reader users */
	ariaLabel: {type: String, default: null},
	/** This value will be used as the `aria-labelledby` attribute for the table if there's no slot/template "label" provided. */
	labelledBy: {type: String, default: null},
	/** This value will be used as the `aria-describedby` attribute for the table if there's no slot/template "description" provided. */
	describedBy: {type: String, default: null},
	/**
	 * {column: String, direction: String}, use useSorting composable to control sortDescriptor
	 */
	sortDescriptor: {type: Object, default: null, required: false},
	showSpinner: {type: Boolean, default: false},
});

const {sortDescriptor} = toRefs(props);

// Registered by TableColumn, used for colspans
const columnsCount = ref(0);
// Registered by TableRow, used for empty states and footer striping
const rowCount = ref(0);
// Row counts per row group (TableRowGroupWrapper)
const groupRowCounts = ref({});

const registerRow = (groupId) => {
	rowCount.value++;

	if (groupId) {
		groupRowCounts.value[groupId] ??= 0;
		groupRowCounts.value[groupId]++;
	}
};

const unregisterRow = (groupId) => {
	rowCount.value--;

	if (groupId) {
		groupRowCounts.value[groupId]--;
	}
};

const getGroupRowCount = (groupId) => {
	return groupRowCounts.value[groupId] ?? 0;
};

const isFooterDarker = computed(() => {
	return !!(rowCount.value % 2);
});

const slots = useSlots();
const tableId = useId();
const labelId = slots.label ? useId() : null;
const descriptionId = slots.description ? useId() : null;
const tableContext = {
	sortDescriptor,
	onSort,
	columnsCount,
	rowCount,
	registerRow,
	unregisterRow,
	tableId,
	getGroupRowCount,
};

provide('tableContext', tableContext);
</script>
