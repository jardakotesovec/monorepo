<template>
	<div>
		<ItemTable
			:label="t('context.contexts')"
			:items="hostedJournalManagerStore.shownJournals"
			:get-item-title="({name}) => localize(name)"
			:columns="hostedJournalManagerStore.columns"
			:cells="cells"
			:get-item-actions="hostedJournalManagerStore.getItemActions"
			:ordering="
				hostedJournalManagerStore.searchPhrase
					? null
					: hostedJournalManagerStore.ordering
			"
			:is-loading="hostedJournalManagerStore.isLoading"
			:empty-text="
				hostedJournalManagerStore.searchPhrase
					? t('common.noItemsFound')
					: t('admin.journals.noneCreated')
			"
			@action="(name, journal) => hostedJournalManagerStore[name](journal)"
		>
			<template #top-controls>
				<Search
					:search-phrase="hostedJournalManagerStore.searchPhrase"
					@search-phrase-changed="hostedJournalManagerStore.setSearchPhrase"
				/>
				<PkpButton @click="hostedJournalManagerStore.journalAdd()">
					{{ t('admin.contexts.create') }}
				</PkpButton>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import HostedJournalManagerCellName from './HostedJournalManagerCellName.vue';
import {useHostedJournalManagerStore} from './hostedJournalManagerStore.js';

const {t, localize} = useLocalize();
const hostedJournalManagerStore = useHostedJournalManagerStore();
const cells = {HostedJournalManagerCellName};
</script>
