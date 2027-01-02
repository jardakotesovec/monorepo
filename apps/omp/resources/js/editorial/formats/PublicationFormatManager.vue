<template>
	<div class="flex flex-col gap-y-8">
		<ItemTable
			:label="t('submission.publicationFormats')"
			:items="formatManagerStore.formats"
			:columns="formatManagerStore.columns"
			:cells="{PublicationFormatCellName}"
			:get-item-title="({name}) => localize(name)"
			:get-item-actions="formatManagerStore.getItemActions"
			:ordering="formatManagerStore.ordering"
			:is-loading="formatManagerStore.isLoading"
			@action="(name, format) => formatManagerStore[name]({format})"
		>
			<template v-if="publication.can.manageGalleys" #top-controls>
				<PkpButton @click="formatManagerStore.formatAdd()">
					{{ t('grid.action.addFormat') }}
				</PkpButton>
			</template>
		</ItemTable>
		<ItemTable
			v-for="format in formatManagerStore.formatsWithFiles"
			:key="format.id"
			:label="`${localize(format.name)}: ${t('submission.files')}`"
			:items="format.files"
			:columns="formatManagerStore.getFileColumns(format)"
			:cells="{PublicationFormatFileCellName}"
			:get-item-title="({name}) => localize(name)"
			:get-item-actions="
				(file) => formatManagerStore.getFileActions({format, file})
			"
			@action="(name, file) => formatManagerStore[name]({format, file})"
		>
			<template v-if="format.can.update" #top-controls>
				<PkpButton @click="formatManagerStore.fileSelect({format})">
					{{ t('editor.submission.selectFiles') }}
				</PkpButton>
				<PkpButton @click="formatManagerStore.fileAdd({format})">
					{{ t('common.upload.addFile') }}
				</PkpButton>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import PublicationFormatCellName from './PublicationFormatCellName.vue';
import PublicationFormatFileCellName from './PublicationFormatFileCellName.vue';
import {usePublicationFormatManagerStore} from './publicationFormatManagerStore.js';

/** The forms in which readers get a book, each with its files */
const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const formatManagerStore = usePublicationFormatManagerStore(props);
</script>
