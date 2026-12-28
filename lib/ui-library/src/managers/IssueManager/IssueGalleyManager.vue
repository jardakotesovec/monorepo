<template>
	<ItemTable
		:label="t('editor.issues.galleys')"
		:description="t('editor.issues.issueGalleysDescription')"
		:items="issueGalleyManagerStore.galleys"
		:get-item-title="({label}) => label"
		:columns="issueGalleyManagerStore.columns"
		:cells="{IssueGalleyManagerCellName}"
		:get-item-actions="issueGalleyManagerStore.getItemActions"
		:ordering="issue.can.update ? issueGalleyManagerStore.ordering : null"
		:is-loading="issueGalleyManagerStore.isLoading"
		@action="(name, galley) => issueGalleyManagerStore[name](galley)"
	>
		<template v-if="issue.can.update" #top-controls>
			<PkpButton @click="issueGalleyManagerStore.issueGalleyAdd()">
				{{ t('grid.action.addIssueGalley') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import IssueGalleyManagerCellName from './IssueGalleyManagerCellName.vue';
import {useIssueGalleyManagerStore} from './issueGalleyManagerStore.js';

const props = defineProps({issue: {type: Object, required: true}});

const {t} = useLocalize();
const issueGalleyManagerStore = useIssueGalleyManagerStore(props);
</script>
