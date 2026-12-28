<template>
	<FieldFrame
		:field="field"
		:control-id="field.getId('hiddenFileId')"
		class="pkpFormField--upload"
	>
		<div :id="field.controlId" ref="control" aria-live="polite">
			<div v-if="field.currentValue" class="pkpFormField--upload__preview">
				<slot
					name="preview"
					:value="field.currentValue"
					:set-value="(value) => (field.currentValue = value)"
					:file="file"
				>
					<span class="pkpFormField--upload__fileName">
						<a
							v-if="field.currentValue.url"
							:href="field.currentValue.url"
							target="_blank"
							rel="noopener noreferrer"
							class="text-primary underline hover:text-hover focus:text-hover"
						>
							{{ fileName }}
						</a>
						<template v-else>{{ fileName }}</template>
					</span>
				</slot>
				<div class="pkpFormField--upload__previewActions">
					<PkpButton is-warnable @click="clear">
						{{ t('common.remove') }}
					</PkpButton>
					<PkpButton v-if="canRestore" @click="restore">
						{{ restoreLabel }}
					</PkpButton>
					<FieldProgress :field="field" />
				</div>
			</div>
			<!-- Stays in the page for screen readers, and because Dropzone holds its elements. -->
			<div :class="{'-screenReader': field.currentValue}">
				<VueDropzone
					v-if="isMounted"
					:id="field.getId('dropzone')"
					ref="dropzone"
					:options="dropzoneOptions"
					@vdropzone-file-added="onFileAdded"
					@vdropzone-thumbnail="onThumbnail"
					@vdropzone-success="onSuccess"
					@vdropzone-error="onError"
					@vdropzone-removed-file="onFileRemoved"
				/>
				<div class="pkpFormField--upload__uploadActions">
					<!-- For those who use a keyboard -->
					<PkpButton
						:id="field.getId('clickable')"
						class="pkpFormField--upload__addFile"
						:disabled="!!file"
					>
						{{ uploadFileLabel }}
					</PkpButton>
					<PkpButton
						v-if="canRestore && !field.currentValue"
						class="pkpFormField--upload__restore"
						@click="restore"
					>
						{{ restoreLabel }}
					</PkpButton>
					<FieldProgress v-if="!field.currentValue" :field="field" />
				</div>
			</div>
		</div>
	</FieldFrame>
</template>

<script setup>
import {computed, nextTick, onMounted, ref, shallowRef} from 'vue';
import VueDropzone from 'dropzone-vue3';
import PkpButton from '@/components/Button/Button.vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import {parseDropzoneError} from '@/composables/useDropzoneDragDrop';
import {getCSRFToken} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getUploadLimit} from '@/utils/uploadLimit';

/** The value is `{name, url}` of a file that is there, or `{uploadId, name}` of a new one. */
const props = defineProps({
	...fieldProps,
	/** [Options](https://docs.dropzone.dev/configuration/basics/configuration-options) of Dropzone */
	options: {type: Object, default: () => ({})},
	/** A picture with an `altText` in the value, see FieldUploadImage */
	isImage: Boolean,
	restoreLabel: {type: String, default: ''},
	uploadFileLabel: {type: String, default: ''},
});
const emit = defineEmits(fieldEmits);
/** Why files were not taken. The value is as before, so the form can be saved. */
const refusals = ref([]);
const field = useField(props, emit, {notes: refusals});
const {t} = useLocalize();

/** What Dropzone knows about the file that was added */
const file = shallowRef(null);
const fileName = computed(
	() => file.value?.upload.filename ?? field.currentValue.name,
);

const initialValue = field.currentValue || null;
const canRestore = computed(
	() => !!initialValue && !(field.currentValue && !field.currentValue.uploadId),
);

function clearErrors() {
	refusals.value = [];
	emit('set-errors', props.name, [], props.localeKey);
}

const control = ref(null);

/** What had the focus may be gone when the preview comes or goes. */
async function focusControl() {
	await nextTick();
	control.value?.querySelector('input, button')?.focus();
}

function clear() {
	field.currentValue = null;
	file.value = null;
	dropzone.value.dropzone.removeAllFiles();
	focusControl();
	clearErrors();
}

function restore() {
	field.currentValue = initialValue;
	file.value = null;
	focusControl();
	clearErrors();
}

/** Dropzone looks for its elements in the page, so they have to be there first. */
const isMounted = ref(false);
const dropzone = ref(null);
onMounted(async () => {
	isMounted.value = true;
	await nextTick();
	const input = dropzone.value?.dropzone.hiddenFileInput;
	if (input) {
		input.id = field.getId('hiddenFileId');
		input.setAttribute('aria-describedby', field.describedBy ?? '');
	}
});

const dropzoneOptions = computed(() => ({
	url: useUrl('uploads').apiUrl.value,
	method: 'POST',
	thumbnailWidth: 240,
	maxFiles: 1,
	hiddenInputContainer: `#${field.controlId}`,
	clickable: [`#${field.controlId} .dropzone`, `#${field.getId('clickable')}`],
	addRemoveLinks: true,
	previewTemplate: `<div class="dz-preview">
		<img class="dz-image" data-dz-thumbnail />
		<div class="dz-details">
			<div class="dz-filename"><span data-dz-name></span></div>
			<div class="dz-progress"><span class="dz-upload" data-dz-uploadprogress></span></div>
		</div>
	</div>`,
	// As Dropzone does it, except that it takes the error event for the
	// address of the picture when a file cannot be shown.
	thumbnail: ({previewElement}, dataUrl) => {
		if (typeof dataUrl !== 'string' || !previewElement) {
			return;
		}
		previewElement.classList.replace('dz-file-preview', 'dz-image-preview');
		previewElement.querySelector('[data-dz-thumbnail]').src = dataUrl;
	},
	headers: {Accept: 'application/json', 'X-Csrf-Token': getCSRFToken()},
	dictDefaultMessage: t('form.dropzone.dictDefaultMessage'),
	dictFallbackMessage: t('form.dropzone.dictFallbackMessage'),
	dictFallbackText: t('form.dropzone.dictFallbackText'),
	...getUploadLimit(),
	dictInvalidFileType: t('form.dropzone.dictInvalidFileType'),
	dictResponseError: t('form.dropzone.dictResponseError'),
	dictCancelUpload: t('form.dropzone.dictCancelUpload'),
	dictUploadCanceled: t('form.dropzone.dictUploadCanceled'),
	dictCancelUploadConfirmation: t('form.dropzone.dictCancelUploadConfirmation'),
	dictRemoveFile: t('form.dropzone.dictRemoveFile'),
	dictMaxFilesExceeded: t('form.dropzone.dictMaxFilesExceeded'),
	...props.options,
}));

function onFileAdded(added) {
	file.value = {...added};
	clearErrors();
}

function onFileRemoved(removed) {
	// Of several files that were dropped, one may stay.
	if (file.value?.upload.uuid === removed.upload.uuid) {
		file.value = null;
	}
}

/** Another one can be chosen at once. */
function refuse(refused, messages) {
	refused.isRefused = true;
	dropzone.value.dropzone.removeFile(refused);
	refusals.value = [...refusals.value, ...messages];
}

function onSuccess(uploaded, {data}) {
	if (uploaded.isRefused) {
		return;
	}
	field.currentValue = props.isImage
		? {
				uploadId: data.id,
				// The new picture mostly shows the same. An empty field would be easy to miss.
				altText: field.currentValue?.altText || initialValue?.altText || '',
			}
		: {uploadId: data.id, name: data.name};
	focusControl();
}

function onError(refused, message) {
	// It was removed during the upload, by the person or by refuse().
	if (refused.status === 'canceled') {
		return;
	}
	refuse(refused, parseDropzoneError(message));
}

function onThumbnail(shown, dataUrl) {
	if (!props.isImage || shown.isRefused) {
		return;
	}
	if (typeof dataUrl !== 'string') {
		// The server may have taken it already, or not yet, see onSuccess().
		if (field.currentValue) {
			field.currentValue = null;
		}
		refuse(shown, [t('form.invalidImage')]);
		return;
	}
	file.value = {...shown};
	focusControl();
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--upload__preview {
	display: flex;
	justify-content: space-between;
	gap: 1rem;
	padding: 1rem;
	border: @bg-border;
	border-radius: 2px;
	font-size: @font-sml;
	line-height: 1.8em;
}

.pkpFormField--upload__fileName {
	padding: 0.25rem 0;
}

.pkpFormField--upload__restore {
	margin-top: 0.5rem;
	margin-inline-end: 0.5rem;
}

.pkpFormField--upload__addFile {
	margin-top: 0.5rem;
}

.pkpFormField--upload .multilingualProgress {
	margin-inline-start: 0.5rem;
}

.pkpFormField--upload__uploadActions,
.pkpFormField--upload__previewActions {
	.pkpButton + .pkpButton {
		margin-inline-start: 0.5rem;
	}
}

// Dropzone.js
@keyframes progressBar {
	0% {
		background: @primary;
	}
	50% {
		background: @primary-lift;
	}
	100% {
		background: @primary;
	}
}

.pkpFormField--upload {
	.dz-message {
		padding: 1rem;
		border: 1px dashed @bg-border-color;
		border-radius: 2px;
		text-align: center;
		font-size: @font-sml;
		color: @text-light;
		cursor: pointer;
	}

	.dz-started {
		.dz-message {
			display: none;
		}
	}

	.dz-preview {
		position: relative;
		display: flex;
		justify-content: space-between;
		gap: 1rem;
		padding: 1rem;
		border: @bg-border;
		border-radius: 2px;
		font-size: @font-tiny;
		line-height: 1.5em;
	}

	.dz-details {
		flex-grow: 1;
	}

	.dz-filename {
		white-space: nowrap;
		overflow-x: hidden;
		text-overflow: ellipsis;
	}

	.dz-progress {
		position: relative;
		margin-top: 1rem;
		height: 0.5rem;
		background: @bg;
		border-radius: 0.25rem;
		overflow: hidden; // apply border-radius to progress bar
	}

	.dz-upload {
		position: absolute;
		top: 0;
		inset-inline-start: 0;
		display: block;
		height: 0.5rem;
		background: @primary;
		transition: 0.2s all;
		animation: progressBar 1s infinite;
	}

	.dz-remove {
		background: @lift;
	}

	.dz-image {
		display: none;
	}
}
</style>
