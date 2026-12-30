<template>
	<ItemTable
		:label="t('section.sections')"
		:items="sectionManagerStore.sections"
		:get-item-title="(section) => localize(section.title)"
		:columns="sectionManagerStore.columns"
		:get-item-actions="sectionManagerStore.getItemActions"
		:ordering="sectionManagerStore.ordering"
		:is-loading="sectionManagerStore.isLoading"
		@action="(name, section) => sectionManagerStore[name](section)"
	>
		<template #top-controls>
			<PkpButton @click="sectionManagerStore.sectionAdd()">
				{{ t('manager.sections.create') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSectionManagerStore} from './sectionManagerStore.js';

const {t, localize} = useLocalize();
const sectionManagerStore = useSectionManagerStore();
</script>
