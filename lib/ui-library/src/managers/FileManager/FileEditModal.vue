<template>
	<SideModalBody>
		<template #title>
			{{
				file.fileStage === 'media'
					? t('grid.action.editMetadata')
					: t('grid.action.editFile')
			}}
		</template>
		<SideModalLayoutBasic>
			<BuiltForm
				:id="formId"
				:build="build"
				warn-on-close
				@cancel="closeModal()"
				@success="onSuccess"
			/>
		</SideModalLayoutBasic>
		<SideModalLayoutBasic v-if="file.supportsDependentFiles">
			<DependentFileManager
				:submission="submission"
				:file="file"
				:read-only="!file.can.update"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import DependentFileManager from './DependentFileManager.vue';
import {buildFileMetadataForm} from './fileMetadataForm.js';
import {useProgressStore} from '@/stores/progressStore';

const props = defineProps({
	/** At least `id` and `locale` */
	submission: {type: Object, required: true},
	/** From the API */
	file: {type: Object, required: true},
	onSaved: {type: Function, required: true},
});

const {t} = useLocalize();
const {notify} = useNotify();
const closeModal = inject('closeModal');
const {block} = useProgressStore();

// The window for a dependent file is opened over that of the file it belongs to.
const formId =
	props.file.fileStage === 'dependent'
		? 'dependentFileMetadata'
		: 'submissionFileMetadata';

async function build(form) {
	const path = `submissions/${props.submission.id}/files`;
	const {data, fetch} = useFetch(useUrl(path).apiUrl, {
		query: {fileStages: ['submission']},
	});
	await fetch();

	buildFileMetadataForm(form, {
		id: formId,
		action: useUrl(`${path}/${props.file.id}`).apiUrl.value,
		method: 'PATCH',
		locale: props.submission.locale,
		languages: data.value?.meta.languages ?? [props.submission.locale],
		fileStage: props.file.fileStage,
		category: props.file.genre?.category,
		file: props.file,
		submitLabel: t('common.save'),
		cancelLabel: t('common.cancel'),
	});
}

function onSuccess(file) {
	notify(t('common.changesSaved'), 'success');
	closeModal();
	block(() => props.onSaved(file));
}
</script>
