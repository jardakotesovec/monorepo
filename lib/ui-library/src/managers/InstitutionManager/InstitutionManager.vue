<template>
	<div>
		<ItemTable
			:label="t('institution.institutions')"
			:items="institutionManagerStore.institutions"
			:columns="institutionManagerStore.columns"
			:get-item-actions="institutionManagerStore.getItemActions"
			:pagination="institutionManagerStore.pagination"
			:is-loading="institutionManagerStore.isLoading"
			:empty-text="t('common.noItemsFound')"
			@action="
				(name, institution) => institutionManagerStore[name](institution)
			"
			@set-page="institutionManagerStore.setCurrentPage"
		>
			<template #top-controls>
				<Search
					:search-phrase="institutionManagerStore.searchPhrase"
					@search-phrase-changed="institutionManagerStore.setSearchPhrase"
				/>
				<PkpButton @click="institutionManagerStore.institutionAdd()">
					{{ t('grid.action.addInstitution') }}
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
import {useInstitutionManagerStore} from './institutionManagerStore.js';

const {t} = useLocalize();
const institutionManagerStore = useInstitutionManagerStore();
</script>
