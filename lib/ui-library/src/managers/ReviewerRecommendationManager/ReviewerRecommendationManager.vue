<template>
	<ItemTable
		:label="t('manager.reviewerRecommendations')"
		:items="reviewerRecommendationManagerStore.recommendations"
		:columns="reviewerRecommendationManagerStore.columns"
		:get-item-actions="reviewerRecommendationManagerStore.getItemActions"
		:is-loading="reviewerRecommendationManagerStore.isLoading"
		@action="
			(name, recommendation) =>
				reviewerRecommendationManagerStore[name](recommendation)
		"
	>
		<template #top-controls>
			<PkpButton
				@click="reviewerRecommendationManagerStore.recommendationAdd()"
			>
				{{ t('grid.action.addReviewerRecommendation') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useReviewerRecommendationManagerStore} from './reviewerRecommendationManagerStore.js';

const {t} = useLocalize();
const reviewerRecommendationManagerStore =
	useReviewerRecommendationManagerStore();
</script>
