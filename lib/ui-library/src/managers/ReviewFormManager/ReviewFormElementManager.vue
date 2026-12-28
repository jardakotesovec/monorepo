<template>
	<ItemTable
		:label="t('manager.reviewFormElements')"
		:items="reviewFormElementManagerStore.elements"
		:get-item-title="reviewFormElementManagerStore.getQuestion"
		:columns="reviewFormElementManagerStore.columns"
		:get-item-actions="reviewFormElementManagerStore.getItemActions"
		:ordering="reviewFormElementManagerStore.ordering"
		:is-loading="reviewFormElementManagerStore.isLoading"
		:empty-text="t('manager.reviewFormElements.noneCreated')"
		@action="(name, element) => reviewFormElementManagerStore[name](element)"
	>
		<template #top-controls>
			<PkpButton @click="reviewFormElementManagerStore.elementAdd()">
				{{ t('manager.reviewFormElements.create') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useReviewFormElementManagerStore} from './reviewFormElementManagerStore.js';

const props = defineProps({reviewFormId: {type: Number, required: true}});

const {t} = useLocalize();
const reviewFormElementManagerStore = useReviewFormElementManagerStore(props);
</script>
