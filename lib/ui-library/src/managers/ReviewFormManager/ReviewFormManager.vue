<template>
	<ItemTable
		:label="t('manager.reviewForms')"
		:description="t('manager.reviewForms.list.description')"
		:items="reviewFormManagerStore.reviewForms"
		:get-item-title="(reviewForm) => localize(reviewForm.title)"
		:columns="reviewFormManagerStore.columns"
		:get-item-actions="reviewFormManagerStore.getItemActions"
		:ordering="reviewFormManagerStore.ordering"
		:is-loading="reviewFormManagerStore.isLoading"
		:empty-text="t('manager.reviewForms.noneCreated')"
		@action="(name, reviewForm) => reviewFormManagerStore[name](reviewForm)"
	>
		<template #top-controls>
			<PkpButton @click="reviewFormManagerStore.reviewFormAdd()">
				{{ t('manager.reviewForms.create') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useReviewFormManagerStore} from './reviewFormManagerStore.js';

const {t, localize} = useLocalize();
const reviewFormManagerStore = useReviewFormManagerStore();
</script>
