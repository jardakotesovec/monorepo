<template>
	<div>
		<ItemTable
			:label="t('manager.announcementTypes')"
			:items="announcementTypeManagerStore.announcementTypes"
			:columns="announcementTypeManagerStore.columns"
			:get-item-actions="announcementTypeManagerStore.getItemActions"
			:is-loading="announcementTypeManagerStore.isLoading"
			:empty-text="t('manager.announcementTypes.noneCreated')"
			@action="(name, type) => announcementTypeManagerStore[name](type)"
		>
			<template #top-controls>
				<PkpButton @click="announcementTypeManagerStore.announcementTypeAdd()">
					{{ t('grid.action.addAnnouncementType') }}
				</PkpButton>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useAnnouncementTypeManagerStore} from './announcementTypeManagerStore.js';

const {t} = useLocalize();
const announcementTypeManagerStore = useAnnouncementTypeManagerStore();
</script>
