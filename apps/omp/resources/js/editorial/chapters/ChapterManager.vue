<template>
	<ItemTable
		:label="t('submission.chapters')"
		:items="chapterManagerStore.chapters"
		:columns="chapterManagerStore.columns"
		:get-item-title="({fullTitle}) => localize(fullTitle)"
		:get-item-actions="chapterManagerStore.getItemActions"
		:ordering="chapterManagerStore.ordering"
		:is-loading="chapterManagerStore.isLoading"
		@action="(name, chapter) => chapterManagerStore[name]({chapter})"
	>
		<template v-if="publication.can.update" #top-controls>
			<PkpButton @click="chapterManagerStore.chapterAdd()">
				{{ t('submission.chapter.addChapter') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useChapterManagerStore} from './chapterManagerStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const chapterManagerStore = useChapterManagerStore(props);
</script>
