<template>
	<SideModalBody>
		<template #title>{{ t('common.download') }}</template>
		<SideModalLayoutBasic>
			<p class="mb-4 text-base-normal">{{ description }}</p>
			<PkpTable :aria-label="description" class="border-t border-light">
				<TableBody>
					<TableRow v-for="{label, value} in parameters" :key="label">
						<TableCell is-row-header>{{ label }}</TableCell>
						<TableCell>{{ value }}</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
			<ActionPanel v-for="file in files" :key="file.path" class="mt-8">
				<h2>
					{{ file.title }}
					<Tooltip
						v-if="file.note"
						:tooltip="file.note"
						:label="file.noteLabel"
					/>
				</h2>
				<p>{{ file.description }}</p>
				<template #actions>
					<PkpButton
						:is-disabled="isDownloading"
						@click="downloadAndClose(file)"
					>
						{{ file.button }}
					</PkpButton>
				</template>
			</ActionPanel>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject} from 'vue';
import ActionPanel from '@/components/ActionPanel/ActionPanel.vue';
import PkpButton from '@/components/Button/Button.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableRow from '@/components/Table/TableRow.vue';
import Tooltip from '@/components/Tooltip/Tooltip.vue';
import {useDownload} from '@/composables/useDownload';
import {useLocalize} from '@/composables/useLocalize';

/** The numbers of a page of statistics as tables for a spreadsheet program */
defineProps({
	description: {type: String, required: true},
	/** What the tables are limited to: `[{label, value}]` */
	parameters: {type: Array, required: true},
	/** `[{title, description, button, path, query, note, noteLabel}]`; the path in the API, with a CSV */
	files: {type: Array, required: true},
});

const {t} = useLocalize();
const {download, isDownloading} = useDownload();
const closeModal = inject('closeModal');

async function downloadAndClose({path, query}) {
	if (await download(path, {query})) {
		closeModal();
	}
}
</script>
