<template>
	<ItemTable
		:label="t('submission.dataCitations')"
		:description="
			publication.can.update ? t('submission.dataCitations.description') : ''
		"
		:items="dataCitationManagerStore.dataCitations"
		:columns="dataCitationManagerStore.columns"
		:cells="{DataCitationManagerCellCitation}"
		:get-item-title="({title}) => title"
		:get-item-actions="dataCitationManagerStore.getItemActions"
		:ordering="dataCitationManagerStore.ordering"
		:is-loading="dataCitationManagerStore.isLoading"
		:empty-text="t('submission.dataCitations.emptyCitations')"
		@action="
			(name, dataCitation) => dataCitationManagerStore[name]({dataCitation})
		"
	>
		<template v-if="publication.can.update" #top-controls>
			<PkpButton @click="dataCitationManagerStore.dataCitationAdd()">
				{{ t('submission.dataCitations.action.addDataCitation') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import DataCitationManagerCellCitation from './DataCitationManagerCellCitation.vue';
import {useDataCitationManagerStore} from './dataCitationManagerStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const dataCitationManagerStore = useDataCitationManagerStore(props);
</script>
