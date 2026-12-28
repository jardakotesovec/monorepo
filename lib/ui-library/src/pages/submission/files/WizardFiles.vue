<template>
	<ListPanel :items="[...store.files, ...store.uploads]">
		<template #header>
			<PkpHeader>
				<h3>{{ t('submission.files') }}</h3>
				<template #actions>
					<PkpButton ref="addButton" @click="uploader.openFileBrowser()">
						{{ t('common.addFile') }}
					</PkpButton>
				</template>
			</PkpHeader>
		</template>
		<template #itemsEmpty>
			{{ t('submission.upload.instructions') }}
			<button class="-linkButton" @click="uploader.openFileBrowser()">
				{{ t('common.upload.addFile') }}
			</button>
		</template>
		<template #item="{item}">
			<WizardFile
				v-if="item.fileId"
				:file="item"
				:genres="store.mainGenres"
				@edit="store.editFile(item)"
				@remove="store.removeFile(item, () => addButton.$el.focus())"
				@set-genre="(genreId) => store.setGenre(item, genreId)"
			/>
			<FileUploadProgress
				v-else
				:cancel-upload-label="t('form.dropzone.dictCancelUpload')"
				:name="item.name"
				:errors="item.errors ?? []"
				:progress="item.progress"
				@cancel="cancelUpload(item)"
			/>
		</template>
	</ListPanel>
	<FileUploader
		id="wizardFilesUploader"
		ref="uploader"
		:api-url="useUrl('uploads').apiUrl.value"
		:files="store.uploads"
		:upload-progress-label="t('submission.upload.percentComplete')"
		@updated:files="store.setUploads"
	/>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FileUploader from '@/components/FileUploader/FileUploader.vue';
import FileUploadProgress from '@/components/FileUploadProgress/FileUploadProgress.vue';
import PkpHeader from '@/components/Header/Header.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import WizardFile from './WizardFile.vue';
import {useWizardFilesStore} from './wizardFilesStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useWizardFilesStore(props);
const uploader = ref(null);
const addButton = ref(null);

function cancelUpload({id}) {
	uploader.value.cancelUpload(id);
	store.forgetUpload(id);
}
</script>
