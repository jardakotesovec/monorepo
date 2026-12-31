<template>
	<ItemTable
		:label="
			submissionId
				? t('grid.libraryFiles.submission.title')
				: t('manager.publication.library')
		"
		:items="libraryFileManagerStore.files"
		:columns="libraryFileManagerStore.columns"
		:cells="{LibraryFileManagerCellName}"
		:get-item-title="(file) => localize(file.name)"
		:get-item-actions="libraryFileManagerStore.getItemActions"
		:is-loading="libraryFileManagerStore.isLoading"
		@action="(name, file) => libraryFileManagerStore[name](file)"
	>
		<template v-if="libraryFileManagerStore.canAdd" #top-controls>
			<PkpButton @click="libraryFileManagerStore.fileAdd()">
				{{ t('grid.action.addFile') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import LibraryFileManagerCellName from './LibraryFileManagerCellName.vue';
import {useLibraryFileManagerStore} from './libraryFileManagerStore.js';

const props = defineProps({
	/** For the library of a submission. Without it the one of the journal */
	submissionId: {type: Number, default: null},
});

const {t, localize} = useLocalize();
const libraryFileManagerStore = useLibraryFileManagerStore(
	props,
	props.submissionId ? 'submission' : 'journal',
);
</script>
