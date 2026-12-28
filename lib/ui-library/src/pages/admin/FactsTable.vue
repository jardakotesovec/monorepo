<template>
	<PkpTable>
		<template #label>{{ label }}</template>
		<TableHeader>
			<TableColumn>{{ nameHeader }}</TableColumn>
			<TableColumn>{{ valueHeader }}</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="{name, value} in facts" :key="name">
				<TableCell :is-row-header="true" class="w-1/3">{{ name }}</TableCell>
				<TableCell class="break-all">{{ value }}</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';

defineProps({
	label: {type: String, required: true},
	nameHeader: {type: String, required: true},
	valueHeader: {type: String, required: true},
	/** `[{name, value}]` */
	facts: {type: Array, required: true},
});
</script>
