<template>
	<SideModalBody>
		<template #title>{{ title }}</template>
		<SideModalLayoutBasic>
			<label class="mb-4 flex items-center gap-2 text-base-normal">
				<input v-model="showsAllStages" type="checkbox" />
				{{ t('editor.submission.fileList.includeAllStages') }}
			</label>
			<FileSelection
				v-model="selectedIds"
				:groups="shownGroups"
				:fixed-ids="presentIds"
				:is-loading="isLoading"
			>
				<template #label>{{ t('editor.submission.selectFiles') }}</template>
				<template #top-controls>
					<PkpButton @click="upload">
						{{ t('common.upload.addFile') }}
					</PkpButton>
				</template>
				<template #actions="{file}">
					<PkpButton
						v-if="file.can.viewHistory"
						is-link
						:aria-label="`${t('grid.action.moreInformation')}: ${localize(file.name)}`"
						@click="fileSeeNotes({submission, file})"
					>
						{{ t('grid.action.moreInformation') }}
					</PkpButton>
				</template>
			</FileSelection>
			<ButtonRow class="mt-4">
				<Spinner v-if="isSaving" />
				<PkpButton :is-disabled="isSaving" is-warnable @click="closeModal()">
					{{ t('common.cancel') }}
				</PkpButton>
				<PkpButton :is-disabled="isSaving" is-primary @click="save">
					{{ t('common.ok') }}
				</PkpButton>
			</ButtonRow>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, inject, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import FileSelection from '@/components/FileSelection/FileSelection.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {fileLists, getFileList} from './fileLists.js';
import {useSubmissionFiles} from './useSubmissionFiles.js';

/** Puts files from other lists of the submission into one, or uploads new ones there. */
const props = defineProps({
	/** At least `id` and `locale` */
	submission: {type: Object, required: true},
	title: {type: String, required: true},
	/** Of the list that gets the files */
	fileStage: {type: String, required: true},
	/** What files are attached to there, e.g. `{reviewRoundId}` */
	owner: {type: Object, default: () => ({})},
	/** The action of useFileManagerActions() */
	fileUpload: {type: Function, required: true},
	/** The same */
	fileSeeNotes: {type: Function, required: true},
});

const {t, tk, localize} = useLocalize();
const {notify} = useNotify();
const closeModal = inject('closeModal');

const {files, groups, isLoading, fetch} = useSubmissionFiles(
	props.submission.id,
);
fetch();

const presentIds = computed(() =>
	files.value
		.filter(
			({fileStage, reviewRoundId}) =>
				fileStage === props.fileStage &&
				(props.owner.reviewRoundId ?? null) === reviewRoundId,
		)
		.map(({id}) => id),
);

// The files for readers are in no such list. They come from production.
const {
	stage = 'production',
	savedMessageKey,
	uploadTitleKey = tk('submission.upload.proof'),
} = getFileList(props.fileStage) ?? {};
const stageOf = Object.fromEntries(
	Object.values(fileLists).map(({fileStage, stage}) => [fileStage, stage]),
);
const showsAllStages = ref(false);
const shownGroups = computed(() =>
	groups.value.filter(
		({fileStage}) => showsAllStages.value || stageOf[fileStage] === stage,
	),
);

const selectedIds = ref([]);
const {setInitialState} = useFormChanged(ref({fields: []}), [selectedIds], {
	warnOnClose: true,
});

function upload() {
	const {submission, fileStage, owner} = props;
	const title = t(uploadTitleKey);
	props.fileUpload({submission, fileStage, owner, title}, fetch);
}

const isSaving = ref(false);
async function save() {
	isSaving.value = true;
	const copied = [];

	// One after the other, so that they are in the order in which they were chosen.
	for (const id of selectedIds.value) {
		const {fetch, isSuccess} = useFetch(
			useUrl(`submissions/${props.submission.id}/files/${id}/copies`).apiUrl,
			{method: 'POST', body: {fileStage: props.fileStage, ...props.owner}},
		);
		await fetch();
		if (!isSuccess.value) {
			break;
		}
		copied.push(id);
	}
	isSaving.value = false;

	if (copied.length < selectedIds.value.length) {
		// The message about the error is on the screen.
		selectedIds.value = selectedIds.value.filter((id) => !copied.includes(id));
		fetch();
		return;
	}
	if (copied.length) {
		notify(t(savedMessageKey ?? 'common.changesSaved'), 'success');
	}
	setInitialState();
	closeModal();
}
</script>
