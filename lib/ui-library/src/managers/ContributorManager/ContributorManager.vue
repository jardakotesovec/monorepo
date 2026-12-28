<template>
	<ItemTable
		:label="t('publication.contributors')"
		:items="contributorManagerStore.contributors"
		:columns="contributorManagerStore.columns"
		:cells="{ContributorManagerCellName, ContributorManagerCellContact}"
		:get-item-title="contributorManagerStore.getName"
		:get-item-actions="contributorManagerStore.getItemActions"
		:ordering="contributorManagerStore.ordering"
		:is-loading="contributorManagerStore.isLoading"
		:empty-text="t('common.noItemsFound')"
		@action="
			(name, contributor) => contributorManagerStore[name]({contributor})
		"
	>
		<template #top-controls>
			<PkpButton @click="contributorManagerStore.contributorPreview()">
				{{ t('contributor.listPanel.preview') }}
			</PkpButton>
			<PkpButton
				v-if="publication.can.update"
				@click="contributorManagerStore.contributorAdd()"
			>
				{{ t('grid.action.addContributor') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import ContributorManagerCellContact from './ContributorManagerCellContact.vue';
import ContributorManagerCellName from './ContributorManagerCellName.vue';
import {useContributorManagerStore} from './contributorManagerStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const contributorManagerStore = useContributorManagerStore(props);
</script>
