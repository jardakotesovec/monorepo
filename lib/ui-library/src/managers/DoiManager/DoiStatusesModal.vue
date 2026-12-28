<template>
	<SideModalBody>
		<template #title>{{ t('manager.dois.help.statuses.title') }}</template>
		<SideModalLayoutBasic>
			<PkpTable :aria-label="t('manager.dois.help.statuses.title')">
				<TableHeader>
					<TableColumn>{{ t('common.status') }}</TableColumn>
					<TableColumn>{{ t('common.description') }}</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow
						v-for="{value, title, description} in filters.flatMap(
							(group) => group.filters,
						)"
						:key="value"
					>
						<TableCell is-row-header>{{ title }}</TableCell>
						<TableCell>{{ description }}</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';

/** What the statuses mean */
defineProps({
	/** From doiStatuses.js */
	filters: {type: Array, required: true},
});

const {t} = useLocalize();
</script>
