<template>
	<SideModalBody>
		<template #title>{{ t('submission.contributors') }}</template>
		<SideModalLayoutBasic>
			<p class="mb-4 text-lg-normal">
				{{ t('contributor.listPanel.preview.description') }}
			</p>
			<PkpTable :aria-label="t('contributor.listPanel.preview')">
				<TableHeader>
					<TableColumn>
						{{ t('contributor.listPanel.preview.format') }}
					</TableColumn>
					<TableColumn>
						{{ t('contributor.listPanel.preview.display') }}
					</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow v-for="{label, names} in formats" :key="label">
						<TableCell :is-row-header="true">{{ label }}</TableCell>
						<TableCell>{{ names }}</TableCell>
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
import {getNamesWithRoles, getShortNames} from './contributorNames.js';

const props = defineProps({contributors: {type: Array, required: true}});

const {t} = useLocalize();

const formats = [
	{
		label: t('contributor.listPanel.preview.abbreviated'),
		names: getShortNames(props.contributors),
	},
	{
		label: t('contributor.listPanel.preview.publicationLists'),
		names: getNamesWithRoles(
			props.contributors.filter(({includeInBrowse}) => includeInBrowse),
		),
	},
	{
		label: t('contributor.listPanel.preview.full'),
		names: getNamesWithRoles(props.contributors),
	},
];
</script>
