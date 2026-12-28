<template>
	<ItemTable
		:label="
			isPublished
				? t('editor.navigation.issueArchive')
				: t('editor.navigation.futureIssues')
		"
		:items="issueManagerStore.issues"
		:get-item-title="({identification}) => identification"
		:columns="issueManagerStore.columns"
		:cells="{IssueManagerCellName}"
		:get-item-actions="issueManagerStore.getItemActions"
		:ordering="issueManagerStore.ordering"
		:pagination="issueManagerStore.pagination"
		:is-loading="issueManagerStore.isLoading"
		@action="(name, issue) => issueManagerStore[name](issue)"
		@set-page="issueManagerStore.setCurrentPage"
	>
		<template #top-controls>
			<Search
				:search-phrase="issueManagerStore.searchPhrase"
				@search-phrase-changed="issueManagerStore.setSearchPhrase"
			/>
			<PkpButton
				v-if="isPublished && issueManagerStore.hasCustomOrder"
				@click="issueManagerStore.issueResetOrder()"
			>
				{{ t('editor.issues.orderByDate') }}
			</PkpButton>
			<PkpButton v-if="!isPublished" @click="issueManagerStore.issueAdd()">
				{{ t('grid.action.addIssue') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import IssueManagerCellName from './IssueManagerCellName.vue';
import {useIssueManagerStore} from './issueManagerStore.js';

const props = defineProps({
	/** The issues that are online; otherwise those that are not yet */
	isPublished: {type: Boolean, required: true},
});

const {t} = useLocalize();
const issueManagerStore = useIssueManagerStore(
	props,
	props.isPublished ? 'back' : 'future',
);
</script>
