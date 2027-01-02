<template>
	<ItemTable
		:label="t('submission.submit.dependentFiles')"
		:items="files"
		:columns="columns"
		:cells="{FileManagerCellFile}"
		:get-item-actions="getItemActions"
		:get-item-title="({name}) => localize(name)"
		:is-loading="isLoading"
		@action="(name, item) => actions[name](item)"
	>
		<template v-if="canAdd" #top-controls>
			<PkpButton @click="actions.add()">
				{{ t('common.upload.addFile') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import FileManagerCellFile from './FileManagerCellFile.vue';
import {useFileManagerActions} from './useFileManagerActions.js';

/** The files that belong to a web page or XML file: its images and styles */
const props = defineProps({
	/** At least `id` and `locale` */
	submission: {type: Object, required: true},
	/** The file they belong to */
	file: {type: Object, required: true},
	readOnly: {type: Boolean, default: false},
});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();
const {fileUpload, fileEdit, fileSeeNotes, fileDelete} =
	useFileManagerActions();

const {data, isLoading, fetch} = useFetch(
	useUrl(`submissions/${props.submission.id}/files`).apiUrl,
	{query: {parentFileId: props.file.id}},
);
fetch();

const files = computed(() => data.value?.data ?? []);
const canAdd = computed(
	() => !props.readOnly && data.value?.meta.canAddTo.includes('dependent'),
);

const columns = [
	{header: t('common.numero'), props: {getText: ({id}) => id}},
	{
		header: t('common.fileName'),
		isRowHeader: true,
		component: 'FileManagerCellFile',
	},
	{
		header: t('common.dateUploaded'),
		props: {getText: ({createdAt}) => formatShortDate(createdAt)},
	},
	{
		header: t('common.type'),
		props: {getText: ({genre}) => (genre ? localize(genre.name) : '')},
	},
];

function getItemActions({can}) {
	return [
		!props.readOnly &&
			can.update && {label: t('common.edit'), name: 'edit', icon: 'Edit'},
		can.viewHistory && {
			label: t('grid.action.moreInformation'),
			name: 'seeNotes',
			icon: 'View',
		},
		!props.readOnly &&
			can.delete && {
				label: t('common.delete'),
				name: 'remove',
				icon: 'Cancel',
				isWarnable: true,
			},
	].filter(Boolean);
}

const {submission} = props;
const actions = {
	add: () =>
		fileUpload(
			{
				submission,
				fileStage: 'dependent',
				owner: {parentFileId: props.file.id},
				title: t('submission.upload.dependent'),
			},
			fetch,
		),
	edit: (file) => fileEdit({submission, file}, fetch),
	seeNotes: (file) => fileSeeNotes({submission, file}),
	remove: (file) => fileDelete({submission, file}, fetch),
};
</script>
