<template>
	<FilterBar :filters="store.filters" @change="store.setFilter" />
	<ItemTable
		:label="isOpen ? t('manager.payment.open') : t('manager.paymentMethod')"
		:description="isOpen ? t('manager.payment.open.description') : ''"
		:items="store.payments"
		:columns="store.columns"
		:get-item-actions="store.getItemActions"
		:pagination="store.pagination"
		:is-loading="store.isLoading"
		:empty-text="
			store.isLimited
				? t('common.noItemsFound')
				: t('manager.payment.noPayments')
		"
		@action="(name, payment) => store[name](payment)"
		@set-page="store.setCurrentPage"
	>
		<template #top-controls>
			<Search
				:search-phrase="store.searchPhrase"
				@search-phrase-changed="store.setSearchPhrase"
			/>
			<PkpButton
				v-if="!isOpen"
				:is-disabled="store.isDownloading"
				@click="store.exportCsv"
			>
				{{ t('common.export') }}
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
import {usePaymentManagerStore} from './paymentManagerStore.js';

const props = defineProps({
	/** What somebody wants to pay for; otherwise what was paid */
	isOpen: {type: Boolean, required: true},
});

const {t} = useLocalize();
const store = usePaymentManagerStore(props, props.isOpen ? 'open' : 'received');
</script>
