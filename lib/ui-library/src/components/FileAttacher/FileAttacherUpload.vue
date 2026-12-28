<template>
	<div class="relative">
		<div
			v-if="!files.length"
			class="flex min-h-40 items-center justify-center border-2 border-dashed border-light text-base-normal"
		>
			<p>
				{{ t('common.dragAndDropHere') }}
				<PkpButton is-link @click="uploader.openFileBrowser()">
					{{ t('common.orUploadFile') }}
				</PkpButton>
			</p>
		</div>
		<template v-else>
			<ul>
				<li
					v-for="file in files"
					:key="file.id"
					class="border-b border-light py-2"
				>
					<FileUploadProgress
						v-if="isPending(file)"
						:cancel-upload-label="t('form.dropzone.dictCancelUpload')"
						:errors="file.errors"
						:name="file.name"
						:progress="file.progress"
						@cancel="remove(file)"
					/>
					<div v-else class="flex items-center justify-between">
						<File :name="file.name" :mime-type="file.mimeType" />
						<PkpButton
							is-warnable
							:aria-label="t('common.removeItem', {item: file.name})"
							@click="remove(file)"
						>
							{{ t('common.remove') }}
						</PkpButton>
					</div>
				</li>
			</ul>
			<PkpButton class="mt-4" @click="uploader.openFileBrowser()">
				{{ t('common.addFiles') }}
			</PkpButton>
		</template>
		<FileUploader
			:id="uploaderId"
			ref="uploader"
			:api-url="apiUrl"
			:files="files"
			:upload-progress-label="t('submission.upload.percentComplete')"
			@updated:files="update"
		/>
	</div>
</template>

<script setup>
import {ref, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import File from '@/components/File/File.vue';
import FileUploader from '@/components/FileUploader/FileUploader.vue';
import FileUploadProgress from '@/components/FileUploadProgress/FileUploadProgress.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {toAttachment} from './attachments.js';

/** Attaches files from the computer. */
const props = defineProps({
	/** The uploads that are attached, see toAttachment() */
	attachments: {type: Array, required: true},
});

const emit = defineEmits(['update:attachments']);

const {t} = useLocalize();
const {apiUrl} = useUrl('uploads');
const uploader = ref(null);
const uploaderId = `uploader${useId()}`;

/** Those that are there, and those on the way: `{id, name, progress, errors}` */
const files = ref([...props.attachments]);
const isPending = (file) => 'progress' in file;

function update(newFiles) {
	files.value = [...newFiles];
	emit(
		'update:attachments',
		newFiles
			.filter((file) => !isPending(file))
			.map((file) => toAttachment('upload', file)),
	);
}

function remove(removed) {
	if (isPending(removed)) {
		uploader.value.cancelUpload(removed.id);
	}
	update(files.value.filter((file) => file !== removed));
}
</script>
