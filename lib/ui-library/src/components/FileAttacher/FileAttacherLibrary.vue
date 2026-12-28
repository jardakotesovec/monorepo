<template>
	<FileSelection
		:label="t('email.addAttachment.libraryFiles')"
		:groups="groups"
		:model-value="attachments.map(({id}) => id)"
		:is-loading="ofSubmission.isLoading.value || ofJournal.isLoading.value"
		@update:model-value="update"
	/>
</template>

<script setup>
import {computed} from 'vue';
import FileSelection from '@/components/FileSelection/FileSelection.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getLibraryFileTypes} from '@/managers/LibraryFileManager/libraryFileTypes.js';
import {toAttachment} from './attachments.js';

/** Attaches files from the library of the submission and that of the journal. */
const props = defineProps({
	submissionId: {type: Number, required: true},
	/** Those that are attached, see toAttachment() */
	attachments: {type: Array, required: true},
});

const emit = defineEmits(['update:attachments']);

const {t} = useLocalize();

const ofSubmission = useFetch(
	useUrl(`submissions/${props.submissionId}/libraryFiles`).apiUrl,
);
const ofJournal = useFetch(useUrl('libraryFiles').apiUrl);
ofSubmission.fetch();
ofJournal.fetch();

const types = getLibraryFileTypes();
/** Their type is shown where files of a submission have their genre. */
const withType = (files) =>
	(files ?? []).map((file) => ({
		...file,
		genre: {name: types.find(({value}) => value === file.type)?.label},
	}));

const groups = computed(() => [
	{
		key: 'submission',
		title: t('grid.libraryFiles.submission.title'),
		files: withType(ofSubmission.data.value?.data),
	},
	{
		key: 'journal',
		title: t('manager.publication.library'),
		files: withType(ofJournal.data.value?.data),
	},
]);

/** Under the message it has the name that the recipients see. */
const toLibraryAttachment = ({downloadName, ...file}) =>
	toAttachment('libraryFile', {...file, name: downloadName});

function update(ids) {
	const files = groups.value.flatMap(({files}) => files);

	emit(
		'update:attachments',
		ids.map(
			(id) =>
				props.attachments.find((attachment) => attachment.id === id) ??
				toLibraryAttachment(files.find((file) => file.id === id)),
		),
	);
}
</script>
