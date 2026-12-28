<template>
	<div>
		<ItemTable
			:label="t('manager.announcements')"
			:items="announcementManagerStore.announcements"
			:columns="announcementManagerStore.columns"
			:get-item-actions="announcementManagerStore.getItemActions"
			:pagination="announcementManagerStore.pagination"
			:is-loading="announcementManagerStore.isLoading"
			:empty-text="t('manager.announcements.noneCreated')"
			@action="
				(name, announcement) => announcementManagerStore[name](announcement)
			"
			@set-page="announcementManagerStore.setCurrentPage"
		>
			<template #top-controls>
				<Search
					:search-phrase="announcementManagerStore.searchPhrase"
					@search-phrase-changed="announcementManagerStore.setSearchPhrase"
				/>
				<PkpButton @click="announcementManagerStore.announcementAdd()">
					{{ t('grid.action.addAnnouncement') }}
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
import {useAnnouncementManagerStore} from './announcementManagerStore.js';

const {t} = useLocalize();
const announcementManagerStore = useAnnouncementManagerStore();
</script>
