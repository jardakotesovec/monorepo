<template>
	<div>
		<ItemTable
			:label="t('context.contexts')"
			:items="hostedContextManagerStore.shownContexts"
			:get-item-title="({name}) => localize(name)"
			:columns="hostedContextManagerStore.columns"
			:cells="cells"
			:get-item-actions="hostedContextManagerStore.getItemActions"
			:ordering="
				hostedContextManagerStore.searchPhrase
					? null
					: hostedContextManagerStore.ordering
			"
			:is-loading="hostedContextManagerStore.isLoading"
			:empty-text="
				hostedContextManagerStore.searchPhrase
					? t('common.noItemsFound')
					: t('admin.contexts.noneCreated')
			"
			@action="(name, context) => hostedContextManagerStore[name](context)"
		>
			<template #top-controls>
				<Search
					:search-phrase="hostedContextManagerStore.searchPhrase"
					@search-phrase-changed="hostedContextManagerStore.setSearchPhrase"
				/>
				<PkpButton @click="hostedContextManagerStore.contextAdd()">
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
import HostedContextManagerCellName from './HostedContextManagerCellName.vue';
import {useHostedContextManagerStore} from './hostedContextManagerStore.js';

const {t, localize} = useLocalize();
const hostedContextManagerStore = useHostedContextManagerStore();
const cells = {HostedContextManagerCellName};
</script>
