<template>
	<div :id="id" class="fileUploader" :class="{'-isDragging': isDragging}">
		<VueDropzone
			v-if="isMounted"
			:id="`${id}dropzone`"
			ref="dropzone"
			:options="dropzoneOptions"
			@vdropzone-error="onError"
			@vdropzone-files-added="onFilesAdded"
			@vdropzone-removed-file="onRemoved"
			@vdropzone-success="onSuccess"
			@vdropzone-upload-progress="onProgress"
			@vdropzone-total-upload-progress="percent = $event"
			@vdropzone-drop="drop"
		/>
		<span v-if="status" class="-screenReader" role="status">
			{{ status }}
		</span>
	</div>
</template>

<script setup>
import {computed, nextTick, onMounted, ref, useTemplateRef} from 'vue';
import VueDropzone from 'dropzone-vue3';
import {
	parseDropzoneError,
	useDropzoneDragDrop,
} from '@/composables/useDropzoneDragDrop';
import {getCSRFToken} from '@/composables/useFetch';
import {getUploadLimit} from '@/utils/uploadLimit';

const props = defineProps({
	/** Unique on the page */
	id: {type: String, required: true},
	/** Usually `uploads` of the API */
	apiUrl: {type: String, required: true},
	/** Those that are uploaded, as the API answered, and those on the way: `{id, name, progress, errors}` */
	files: {type: Array, required: true},
	/** More [options](https://docs.dropzone.dev/configuration/basics/configuration-options) of Dropzone */
	options: {type: Object, default: () => ({})},
	/** For screen readers: a text with `{$percent}` */
	uploadProgressLabel: {type: String, required: true},
});
const emit = defineEmits([
	/** With all files */
	'updated:files',
]);

defineExpose({openFileBrowser, cancelUpload});

const {isDragging, drop} = useDropzoneDragDrop();

const dropzone = useTemplateRef('dropzone');
// Dropzone looks for the element that it puts its input into.
const isMounted = ref(false);
onMounted(() => (isMounted.value = true));

const dropzoneOptions = computed(() => ({
	method: 'POST',
	url: props.apiUrl,
	hiddenInputContainer: `#${props.id}`,
	addRemoveLinks: true,
	previewTemplate: '<p></p>',
	...getUploadLimit(),
	headers: {
		Accept: 'application/json',
		'X-Csrf-Token': getCSRFToken(),
	},
	...props.options,
}));

const percent = ref(0);
const status = computed(() =>
	percent.value && props.files.some(({errors}) => errors && !errors.length)
		? props.uploadProgressLabel.replace('{$percent}', percent.value.toFixed(0))
		: '',
);

function openFileBrowser() {
	dropzone.value.dropzone.hiddenFileInput.click();
}

function cancelUpload(id) {
	const file = dropzone.value.dropzone.files.find(
		({upload}) => upload.uuid === id,
	);
	if (file) {
		dropzone.value.removeFile(file);
	}
}

function changeFile({upload}, change) {
	emit(
		'updated:files',
		props.files.map((file) => (file.id === upload.uuid ? change(file) : file)),
	);
}

/** Why files were refused, by id. A file that is too large is refused before it is among the files. */
const errorsById = {};

/** Dropzone numbers the files only after it has told of them. */
async function onFilesAdded(added) {
	await nextTick();
	emit('updated:files', [
		...props.files,
		...Array.from(added).map(({upload}) => ({
			id: upload.uuid,
			name: upload.filename,
			progress: upload.progress,
			errors: errorsById[upload.uuid] ?? [],
		})),
	]);
}

/** @param {string|Object} error - A text of Dropzone or an answer of the API */
function onError(file, error) {
	const errors = parseDropzoneError(error);
	errorsById[file.upload.uuid] = errors;
	changeFile(file, (pending) => ({...pending, errors}));
}

function onProgress(file, progress) {
	changeFile(file, (pending) => ({...pending, progress}));
}

function onSuccess(file, response) {
	changeFile(file, () => response.data);
}

function onRemoved({upload}) {
	emit(
		'updated:files',
		props.files.filter(({id}) => id !== upload.uuid),
	);
}
</script>

<style lang="less">
@import '../../styles/_import';

.fileUploader {
	position: absolute;
	width: 0;
	height: 0;
	overflow: hidden;
	opacity: 0;

	.vue-dropzone {
		position: absolute;
		top: 0;
		bottom: 0;
		left: 0;
		right: 0;
		overflow: hidden;
		display: flex;
		justify-content: center;
		align-items: center;
		background: @lift;
		font-size: @font-sml;

		.dz-remove {
			display: none;
		}
	}

	&.-isDragging {
		top: 0;
		right: 0;
		bottom: 0;
		left: 0;
		width: auto;
		height: auto;
		overflow: visible;
		outline: 2px dashed @primary;
		opacity: 1;
		transition: opacity 0.3s ease-in-out;
	}
}
</style>
