<template>
	<div>
		<ItemTable
			:label="t('common.highlights')"
			:items="highlightManagerStore.highlights"
			:get-item-title="({title}) => stripHtml(localize(title))"
			:columns="highlightManagerStore.columns"
			:get-item-actions="highlightManagerStore.getItemActions"
			:ordering="highlightManagerStore.ordering"
			:is-loading="highlightManagerStore.isLoading"
			:empty-text="t('common.noItemsFound')"
			@action="(name, highlight) => highlightManagerStore[name](highlight)"
		>
			<template #top-controls>
				<PkpButton @click="highlightManagerStore.highlightAdd()">
					{{ t('manager.highlights.add') }}
				</PkpButton>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {stripHtml} from '@/utils/html';
import {useHighlightManagerStore} from './highlightManagerStore.js';

const {t, localize} = useLocalize();
const highlightManagerStore = useHighlightManagerStore();
</script>
