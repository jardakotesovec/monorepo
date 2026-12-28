<template>
	<ItemTable
		:label="t('subscriptionManager.subscriptionTypes')"
		:items="store.subscriptionTypes"
		:get-item-title="({name}) => localize(name)"
		:columns="store.columns"
		:get-item-actions="store.getItemActions"
		:ordering="store.ordering"
		:is-loading="store.isLoading"
		:empty-text="t('manager.subscriptionTypes.noneCreated')"
		@action="(name, type) => store[name](type)"
	>
		<template #top-controls>
			<PkpButton @click="store.subscriptionTypeAdd()">
				{{ t('manager.subscriptionTypes.create') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSubscriptionTypeManagerStore} from './subscriptionTypeManagerStore.js';

const {t, localize} = useLocalize();
const store = useSubscriptionTypeManagerStore();
</script>
