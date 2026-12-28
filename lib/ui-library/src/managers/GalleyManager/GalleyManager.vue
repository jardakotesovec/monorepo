<template>
	<ItemTable
		:label="t('submission.layout.galleys')"
		:items="galleyManagerStore.galleys"
		:columns="galleyManagerStore.columns"
		:cells="{GalleyManagerCellName}"
		:get-item-title="({label}) => label"
		:get-item-actions="galleyManagerStore.getItemActions"
		:ordering="galleyManagerStore.ordering"
		:is-loading="galleyManagerStore.isLoading"
		@action="(name, galley) => galleyManagerStore[name]({galley})"
	>
		<template v-if="publication.can.manageGalleys" #top-controls>
			<PkpButton @click="galleyManagerStore.galleyAdd()">
				{{ t('grid.action.addGalley') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import GalleyManagerCellName from './GalleyManagerCellName.vue';
import {useGalleyManagerStore} from './galleyManagerStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const galleyManagerStore = useGalleyManagerStore(props);
</script>
