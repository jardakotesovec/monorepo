<template>
	<SideModalBody>
		<template #title>{{ t('common.insertContent') }}</template>
		<template #default="{closeModal}">
			<SideModalLayoutBasic>
				<div v-if="isLoadingFiles" class="text-base-normal text-secondary">
					{{ t('common.loading') }}
				</div>
				<div v-else-if="!items.length" class="text-base-normal text-secondary">
					{{ t('publication.insertContent.empty') }}
				</div>
				<InsertContent
					v-else
					:items="items"
					@insert="(value) => insert(value, closeModal)"
				/>
			</SideModalLayoutBasic>
		</template>
	</SideModalBody>
</template>

<script setup>
import {computed} from 'vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import InsertContent from '@/components/InsertContent/InsertContent.vue';
import {useUrl} from '@/composables/useUrl';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useDate} from '@/composables/useDate';
import {getFileStages, isRevision} from '@/managers/FileManager/fileLists.js';
import {stripHtml} from '@/utils/html';

const props = defineProps({
	submissionId: {type: Number, required: true},
	onInsert: {type: Function, required: true},
});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();

const path = `submissions/${props.submissionId}`;
const {
	data: files,
	fetch: fetchFiles,
	isLoading: isLoadingFiles,
} = useFetch(useUrl(`${path}/files`).apiUrl, {
	query: {fileStages: getFileStages().filter(isRevision)},
});
const {data: rounds, fetch: fetchRounds} = useFetch(
	useUrl(`${path}/reviewRounds`).apiUrl,
);
fetchFiles();
fetchRounds();

/** What the authors wrote about each of their revised files */
const items = computed(() =>
	(files.value?.data ?? [])
		.map((file) => {
			const round = rounds.value?.data.find(
				({id}) => id === file.reviewRoundId,
			);
			return {
				key: file.id,
				value: stripHtml(file.summaryOfChanges),
				description: [
					round && t('workflow.reviewRoundN', {number: round.round}),
					formatShortDate(file.createdAt),
					localize(file.name),
				]
					.filter(Boolean)
					.join(' \u2022 '),
				summary: file.summaryOfChanges,
			};
		})
		.filter(({value}) => value),
);

function insert(text, closeModal) {
	// InsertContent only knows the text that it shows, here goes the HTML.
	props.onInsert(items.value.find(({value}) => value === text).summary);
	closeModal();
}
</script>
