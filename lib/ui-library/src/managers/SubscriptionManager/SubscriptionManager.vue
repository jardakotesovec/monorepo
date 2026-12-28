<template>
	<FilterBar :filters="store.filters" @change="store.setFilter" />
	<ItemTable
		:label="
			institutional
				? t('subscriptionManager.institutionalSubscriptions')
				: t('subscriptionManager.individualSubscriptions')
		"
		:items="store.subscriptions"
		:columns="store.columns"
		:cells="{SubscriptionManagerCellStatus}"
		:get-item-actions="store.getItemActions"
		:pagination="store.pagination"
		:is-loading="store.isLoading"
		:empty-text="
			store.isLimited
				? t('common.noItemsFound')
				: t('manager.subscriptions.noneCreated')
		"
		@action="(name, subscription) => store[name](subscription)"
		@set-page="store.setCurrentPage"
	>
		<template #top-controls>
			<Search
				:search-phrase="store.searchPhrase"
				@search-phrase-changed="store.setSearchPhrase"
			/>
			<PkpButton :is-disabled="store.isDownloading" @click="store.exportCsv">
				{{ t('common.export') }}
			</PkpButton>
			<PkpButton @click="store.subscriptionAdd()">
				{{ t('manager.subscriptions.create') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import FilterBar from '@/components/Filter/FilterBar.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import SubscriptionManagerCellStatus from './SubscriptionManagerCellStatus.vue';
import {useSubscriptionManagerStore} from './subscriptionManagerStore.js';

const props = defineProps({
	/** The subscriptions of institutions; otherwise those of single readers */
	institutional: {type: Boolean, required: true},
});

const {t} = useLocalize();
const store = useSubscriptionManagerStore(
	props,
	props.institutional ? 'institutional' : 'individual',
);
</script>
