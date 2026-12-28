<template>
	<ItemTable
		:label="t('grid.genres.title')"
		:items="genreManagerStore.genres"
		:get-item-title="(genre) => localize(genre.name)"
		:columns="genreManagerStore.columns"
		:get-item-actions="genreManagerStore.getItemActions"
		:ordering="genreManagerStore.ordering"
		:is-loading="genreManagerStore.isLoading"
		@action="(name, genre) => genreManagerStore[name](genre)"
	>
		<template #top-controls>
			<PkpButton @click="genreManagerStore.genreRestoreDefaults()">
				{{ t('grid.action.restoreDefaults') }}
			</PkpButton>
			<PkpButton @click="genreManagerStore.genreAdd()">
				{{ t('grid.action.addGenre') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useGenreManagerStore} from './genreManagerStore.js';

const {t, localize} = useLocalize();
const genreManagerStore = useGenreManagerStore();
</script>
