<template>
	<FileSelection
		:label="t('workflow.files')"
		:groups="groups"
		:model-value="attachments.map(({id}) => id)"
		:is-loading="isLoading"
		@update:model-value="update"
	/>
</template>

<script setup>
import FileSelection from '@/components/FileSelection/FileSelection.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionFiles} from '@/managers/FileManager/useSubmissionFiles.js';
import {toAttachment} from './attachments.js';

/** Attaches files that are in one of the lists of the submission. */
const props = defineProps({
	submissionId: {type: Number, required: true},
	/** Only of these lists, see fileLists.js */
	fileStages: {type: Array, default: undefined},
	/** Those that are attached, see toAttachment() */
	attachments: {type: Array, required: true},
});

const emit = defineEmits(['update:attachments']);

const {t} = useLocalize();
const {files, groups, isLoading, fetch} = useSubmissionFiles(
	props.submissionId,
	props.fileStages,
);
fetch();

function update(ids) {
	emit(
		'update:attachments',
		ids.map(
			(id) =>
				props.attachments.find((attachment) => attachment.id === id) ??
				toAttachment(
					'submissionFile',
					files.value.find((file) => file.id === id),
				),
		),
	);
}
</script>
