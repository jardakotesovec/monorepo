<template>
	<SideModalBody>
		<template #title>{{ t('publication.mediaFiles.upload') }}</template>
		<template #description>
			{{ t('publication.mediaFiles.upload.description') }}
		</template>
		<SideModalLayoutBasic>
			<div v-if="!genreOptions" class="p-8"><Spinner /></div>
			<FileMediaUploader
				v-else-if="genreOptions.length"
				id="mediaFileAddUploader"
				:genre-options="genreOptions"
				:is-saving="isSaving"
				@uploaded="addFiles"
				@file-count-change="(count) => (uploadedCount = count)"
			/>
			<p v-else class="text-lg-normal">
				{{ t('publication.mediaFiles.upload.noMediaTypes') }}
			</p>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject, ref} from 'vue';
import FileMediaUploader from '@/components/FileMediaUploader/FileMediaUploader.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {loadData} from '@/utils/loadData.js';
import {useProgressStore} from '@/stores/progressStore';

const props = defineProps({
	/** Of the files of the submission in the API */
	path: {type: String, required: true},
	publicationId: {type: Number, required: true},
	onSaved: {type: Function, required: true},
});

const {t, localize} = useLocalize();
const closeModal = inject('closeModal');
const {block} = useProgressStore();

const genreOptions = ref(null);
loadData('genres').then((genres) => {
	genreOptions.value = (genres ?? [])
		.filter(({isDependent, isEnabled}) => isDependent && isEnabled)
		.map(({id, name, supportsFileVariants}) => ({
			value: id,
			label: localize(name),
			supportsFileVariants,
		}));
});

const uploadedCount = ref(0);
const {setInitialState} = useFormChanged(ref({}), [uploadedCount], {
	warnOnClose: true,
});

/** One after the other. If one fails the rest is not lost, the user has been told which message. */
const isSaving = ref(false);
async function addFiles(files) {
	isSaving.value = true;
	let addedCount = 0;
	for (const file of files) {
		const {fetch, isSuccess} = useFetch(useUrl(props.path).apiUrl, {
			method: 'POST',
			body: {...file, fileStage: 'media', publicationId: props.publicationId},
		});
		await fetch();
		addedCount += isSuccess.value ? 1 : 0;
	}
	isSaving.value = false;

	if (addedCount) {
		setInitialState();
		closeModal();
		block(() => props.onSaved());
	}
}
</script>
