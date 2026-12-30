<template>
	<div class="flex flex-col gap-y-8">
		<div class="flex justify-end">
			<PkpButton
				:is-disabled="representativeManagerStore.isLoading"
				@click="representativeManagerStore.representativeAdd()"
			>
				{{ t('grid.action.addRepresentative') }}
			</PkpButton>
		</div>
		<ItemTable
			v-for="{label, items} in tables"
			:key="label"
			:label="label"
			:items="items"
			:columns="representativeManagerStore.columns"
			:get-item-actions="representativeManagerStore.getItemActions"
			:is-loading="representativeManagerStore.isLoading"
			@action="
				(name, representative) =>
					representativeManagerStore[name]({representative})
			"
		/>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useRepresentativeManagerStore} from './representativeManagerStore.js';

const props = defineProps({submission: {type: Object, required: true}});

const {t} = useLocalize();
const representativeManagerStore = useRepresentativeManagerStore(props);

const tables = computed(() => [
	{
		label: t('grid.catalogEntry.agentsCategory'),
		items: representativeManagerStore.agents,
	},
	{
		label: t('grid.catalogEntry.suppliersCategory'),
		items: representativeManagerStore.suppliers,
	},
]);
</script>
