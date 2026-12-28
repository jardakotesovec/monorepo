<template>
	<StatisticsHeader
		:title="t('common.publications')"
		:period="store.period"
		:filters="store.filters"
		filter-id="statistics-filters"
	/>
	<StatisticsFilters
		id="statistics-filters"
		:is-open="store.filters.isOpen"
		:filters="store.filters.filters"
	>
		<UsageTimeline
			path="statistics/publications/timeline"
			:query="store.timelineQuery"
			:period="store.period"
			:types="store.types"
			:type="store.type"
			:title="t('submission.views')"
			:caption="
				store.type === 'galley'
					? t('stats.publications.totalGalleyViews.timelineInterval')
					: t('stats.publications.totalAbstractViews.timelineInterval')
			"
			:value-label="
				store.type === 'galley'
					? t('stats.fileViews')
					: t('submission.abstractViews')
			"
		/>
		<ItemTable
			:label="t('stats.publications.details')"
			:description="
				t('stats.publications.countOfTotal', {
					count: store.items.length,
					total: store.pagination.itemCount,
				})
			"
			item-key="submissionId"
			:items="store.items"
			:columns="store.columns"
			:cells="{StatisticsCellLink}"
			:sort-descriptor="store.sortDescriptor"
			:pagination="store.pagination"
			:is-loading="store.isLoading"
			:empty-text="t('stats.publications.none')"
			@sort="store.turnOrder"
			@set-page="store.setCurrentPage"
		>
			<template #top-controls>
				<PkpButton @click="store.download">
					{{ t('common.downloadReport') }}
				</PkpButton>
				<Search
					:search-phrase="store.searchPhrase"
					:search-label="t('stats.searchSubmissionDescription')"
					@search-phrase-changed="store.setSearchPhrase"
				/>
			</template>
		</ItemTable>
	</StatisticsFilters>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import {usePublicationStatisticsStore} from './publicationStatisticsStore.js';
import StatisticsCellLink from './StatisticsCellLink.vue';
import StatisticsFilters from './StatisticsFilters.vue';
import StatisticsHeader from './StatisticsHeader.vue';
import UsageTimeline from './UsageTimeline.vue';

const {t} = useLocalize();
const store = usePublicationStatisticsStore({});
</script>
