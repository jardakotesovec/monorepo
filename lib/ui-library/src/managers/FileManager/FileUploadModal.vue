<template>
	<SideModalBody>
		<template #title>{{ title }}</template>
		<SideModalLayoutBasic>
			<div v-if="!choices" class="p-8">
				<Spinner />
				<span class="-screenReader">{{ t('common.loading') }}</span>
			</div>
			<Steps
				v-else
				:key="attempt"
				:current="step"
				:started-steps="startedSteps"
				:label="title"
				:progress-label="t('common.showingSteps')"
				:show-steps-label="t('common.showAllSteps')"
				@step:open="openStep"
			>
				<Step id="upload" :label="t('fileManager.upload.file')">
					<div v-if="hasGuidelines" class="px-8 pt-8">
						<PkpButton is-link @click="openGuidelines">
							{{ t('review.anonymousPeerReview.title') }}
						</PkpButton>
					</div>
					<BuiltForm
						:id="`${formId}Upload`"
						:build="buildUploadForm"
						@changed="(isChanged) => (isUploadStarted = isChanged)"
						@success="onUploaded"
					/>
				</Step>
				<Step id="details" :label="t('fileManager.upload.details')">
					<BuiltForm
						v-if="upload"
						:id="`${formId}Details`"
						:key="JSON.stringify(upload)"
						:build="buildDetailsForm"
						@success="onSaved"
					/>
				</Step>
				<Step id="confirm" :label="t('fileManager.upload.confirm')">
					<div v-if="savedFile" class="p-8">
						<h2 class="text-2xl-bold text-heading">
							{{ t('submission.submit.fileAdded') }}
						</h2>
						<File
							class="mt-4"
							:name="localize(savedFile.name)"
							:mime-type="savedFile.mimeType"
							:url="savedFile.url"
						/>
						<div v-if="savedFile.supportsDependentFiles" class="mt-8">
							<DependentFileManager
								:submission="submission"
								:file="savedFile"
							/>
						</div>
						<ButtonRow class="mt-8">
							<PkpButton @click="restart">
								{{ t('submission.submit.newFile') }}
							</PkpButton>
							<PkpButton is-primary @click="closeModal()">
								{{ t('common.complete') }}
							</PkpButton>
						</ButtonRow>
					</div>
				</Step>
			</Steps>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, defineAsyncComponent, inject, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import File from '@/components/File/File.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import Step from '@/components/Steps/Step.vue';
import Steps from '@/components/Steps/Steps.vue';
import {useFetch} from '@/composables/useFetch';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {escapeHtml} from '@/utils/html';
import {loadData} from '@/utils/loadData.js';
import {getStageNames, isReviewStage} from '@/utils/stages';
import {getFileList} from './fileLists.js';
import {findSimilar} from './fileNames.js';
import {buildFileMetadataForm} from './fileMetadataForm.js';
import {buildFileUploadForm} from './fileUploadForm.js';

// It opens this window for its own files.
const DependentFileManager = defineAsyncComponent(
	() => import('./DependentFileManager.vue'),
);

const props = defineProps({
	/** At least `id` and `locale` */
	submission: {type: Object, required: true},
	title: {type: String, required: true},
	/** Where the file goes, e.g. `copyedited` */
	fileStage: {type: String, required: true},
	/** What it is attached to there, with the name of the API: `{reviewRoundId}` … */
	owner: {type: Object, default: () => ({})},
});

const {t, localize} = useLocalize();
const {openDialog} = useModal();
const closeModal = inject('closeModal');
const {context: journal} = useSessionStore();

// A window for dependent files is opened over one for others.
const formId =
	props.fileStage === 'dependent' ? 'dependentFile' : 'submissionFile';
const filesPath = `submissions/${props.submission.id}/files`;

const choices = ref(null);
async function loadChoices() {
	const list = useFetch(useUrl(filesPath).apiUrl, {
		query:
			props.fileStage === 'dependent'
				? props.owner
				: {fileStages: [props.fileStage], ...props.owner},
	});
	const [genres] = await Promise.all([loadData('genres'), list.fetch()]);
	if (genres && list.data.value) {
		choices.value = {
			genres,
			files: list.data.value.data,
			languages: list.data.value.meta.languages,
		};
	}
}
loadChoices();

/**
 * The file is only kept on the server after the second step. Who stops before
 * leaves nothing behind, and can go back to choose another one.
 */
const upload = ref(null);
const savedFile = ref(null);
const attempt = ref(1);
const step = ref('upload');
const startedSteps = computed(() =>
	['upload', upload.value && 'details', savedFile.value && 'confirm'].filter(
		Boolean,
	),
);

function openStep(id) {
	// There is no way back to a file that is already there.
	if (!savedFile.value) {
		step.value = id;
	}
}

/** Something was chosen in the first step, and not taken to the second one yet. */
const isUploadStarted = ref(false);
const unsaved = computed(() =>
	savedFile.value ? null : upload.value || isUploadStarted.value || null,
);
const {setInitialState} = useFormChanged(ref({fields: []}), [unsaved], {
	warnOnClose: true,
});

function buildUploadForm(form) {
	const {files, genres} = choices.value;

	buildFileUploadForm(form, {
		id: `${formId}Upload`,
		fileStage: props.fileStage,
		files,
		genres,
	});
}

function onUploaded({file, genreId, revisedFileId}) {
	const revised = choices.value.files.find(
		({id}) => id === Number(revisedFileId),
	);
	const similar =
		!revised &&
		findSimilar(
			file.name,
			choices.value.files.filter(({can}) => can.revise),
			({name}) => localize(name),
		);

	if (similar) {
		askWhetherRevision(similar, (isRevision) =>
			goToDetails(file, genreId, isRevision ? similar : null),
		);
	} else {
		goToDetails(file, genreId, revised);
	}
}

function askWhetherRevision(file, onAnswer) {
	const answer = (label, isRevision) => ({
		label,
		callback: (close) => {
			close();
			onAnswer(isRevision);
		},
	});

	openDialog({
		title: t('submission.upload.possibleRevision'),
		message: t('fileManager.possibleRevision', {
			name: escapeHtml(localize(file.name)),
		}),
		modalStyle: 'primary',
		actions: [
			{...answer(t('common.yes'), true), isPrimary: true},
			answer(t('common.no'), false),
		],
	});
}

function goToDetails(file, genreId, revised) {
	upload.value = {
		...file,
		genreId: revised?.genreId ?? (genreId || null),
		revisedFileId: revised?.id ?? null,
	};
	step.value = 'details';
}

function buildDetailsForm(form) {
	const {uploadId, name, genreId, revisedFileId} = upload.value;
	const {files, genres, languages} = choices.value;
	const revised = files.find(({id}) => id === revisedFileId);
	const genre = genres.find(({id}) => id === genreId) ?? revised?.genre;

	buildFileMetadataForm(form, {
		id: `${formId}Details`,
		action: useUrl(revised ? `${filesPath}/${revised.id}/revisions` : filesPath)
			.apiUrl.value,
		method: 'POST',
		locale: props.submission.locale,
		languages,
		fileStage: props.fileStage,
		category: genre?.category,
		file: {
			...revised,
			name: {...revised?.name, [props.submission.locale]: name},
		},
		submitLabel: t('common.continue'),
		toRequest: (values) =>
			revised
				? {...values, uploadId}
				: {
						...values,
						uploadId,
						fileStage: props.fileStage,
						...props.owner,
						...(genreId && {genreId}),
					},
	});
}

function onSaved(file) {
	savedFile.value = file;
	step.value = 'confirm';
	setInitialState();
}

function restart() {
	upload.value = null;
	savedFile.value = null;
	choices.value = null;
	step.value = 'upload';
	attempt.value++;
	setInitialState();
	loadChoices();
}

// Only what reviewers and authors get to see of each other.
const hasGuidelines =
	journal?.features.anonymityGuidelines &&
	['submission', ...getStageNames().filter(isReviewStage)].includes(
		getFileList(props.fileStage)?.stage,
	);
function openGuidelines() {
	openDialog({
		title: t('review.anonymousPeerReview.title'),
		message: t('review.anonymousPeerReview'),
		modalStyle: 'primary',
		actions: [
			{
				label: t('common.close'),
				isPrimary: true,
				callback: (close) => close(),
			},
		],
	});
}
</script>
