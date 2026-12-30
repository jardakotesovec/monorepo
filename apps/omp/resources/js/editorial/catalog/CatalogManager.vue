<template>
	<div>
		<FilterBar
			v-if="catalogManagerStore.filters.length"
			:filters="catalogManagerStore.filters"
			@change="catalogManagerStore.setPlace"
		/>
		<ItemTable
			:label="catalogManagerStore.placeName"
			:description="t('catalog.manage.description')"
			:items="catalogManagerStore.books"
			:columns="catalogManagerStore.columns"
			:get-item-title="({title}) => localize(title)"
			:get-item-actions="catalogManagerStore.getItemActions"
			:ordering="catalogManagerStore.ordering"
			:pagination="catalogManagerStore.pagination"
			:cells="{CatalogCellTitle}"
			:is-loading="catalogManagerStore.isLoading"
			:empty-text="t('common.noItemsFound')"
			@action="(name, book) => catalogManagerStore[name](book)"
			@set-page="catalogManagerStore.setCurrentPage"
		>
			<template #top-controls>
				<Search
					:search-phrase="catalogManagerStore.searchPhrase"
					:search-label="t('catalog.manage.filter.searchByAuthorOrTitle')"
					@search-phrase-changed="catalogManagerStore.setSearchPhrase"
				/>
				<PkpButton @click="catalogManagerStore.entriesAdd()">
					{{ t('submission.catalogEntry.new') }}
				</PkpButton>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import FilterBar from '@/components/Filter/FilterBar.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import CatalogCellTitle from './CatalogCellTitle.vue';
import {useCatalogManagerStore} from './catalogManagerStore.js';

const {t, localize} = useLocalize();
const catalogManagerStore = useCatalogManagerStore();
</script>
