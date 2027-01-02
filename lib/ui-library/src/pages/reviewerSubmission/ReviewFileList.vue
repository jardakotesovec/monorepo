<template>
	<PkpTable>
		<template #label>
			<h3>{{ label }}</h3>
		</template>
		<template v-if="description" #description>{{ description }}</template>
		<TableHeader>
			<TableColumn>{{ t('common.numero') }}</TableColumn>
			<TableColumn>{{ t('common.fileName') }}</TableColumn>
			<TableColumn>{{ t('common.dateUploaded') }}</TableColumn>
			<TableColumn>{{ t('common.type') }}</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="file in files" :key="file.id">
				<TableCell>{{ file.id }}</TableCell>
				<TableCell is-row-header>
					<File
						:name="localize(file.name)"
						:mime-type="file.mimeType"
						:url="file.url ?? undefined"
					/>
				</TableCell>
				<TableCell>{{ formatShortDate(file.createdAt) }}</TableCell>
				<TableCell>
					<Badge
						v-if="file.genre"
						:is-primary="!file.genre.isDependent && !file.genre.isSupplementary"
					>
						{{ localize(file.genre.name) }}
					</Badge>
				</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import File from '@/components/File/File.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** Files to download */
defineProps({
	label: {type: String, required: true},
	description: {type: String, default: ''},
	/** From the API */
	files: {type: Array, required: true},
});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();
</script>
