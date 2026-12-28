<template>
	<StatisticsHeader :title="t('issue.issues')" :period="store.period" />
	<UsageTimeline
		path="statistics/issues/timeline"
		:query="store.timelineQuery"
		:period="store.period"
		:types="store.types"
		:type="store.type"
		:title="t('stats.issues.details')"
		:caption="
			store.type === 'galley'
				? t('stats.downloads.timelineInterval')
				: t('stats.views.timelineInterval')
		"
		:value-label="
			store.type === 'galley' ? t('stats.downloads') : t('stats.views')
		"
	/>
	<ItemTable
		:label="t('stats.issues.details')"
		:description="
			t('stats.issues.countOfTotal', {
				count: store.items.length,
				total: store.pagination.itemCount,
			})
		"
		item-key="issueId"
		:items="store.items"
		:columns="store.columns"
		:cells="{StatisticsCellLink}"
		:sort-descriptor="store.sortDescriptor"
		:pagination="store.pagination"
		:is-loading="store.isLoading"
		:empty-text="t('stats.issues.none')"
		@sort="store.turnOrder"
		@set-page="store.setCurrentPage"
	>
		<template #top-controls>
			<Tooltip
				:tooltip="t('stats.issues.tooltip.text')"
				:label="t('stats.issues.tooltip.label')"
			/>
			<PkpButton @click="store.download">
				{{ t('common.downloadReport') }}
			</PkpButton>
			<Search
				:search-phrase="store.searchPhrase"
				:search-label="t('stats.issues.searchIssueDescription')"
				@search-phrase-changed="store.setSearchPhrase"
			/>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import Tooltip from '@/components/Tooltip/Tooltip.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useIssueStatisticsStore} from './issueStatisticsStore.js';
import StatisticsCellLink from './StatisticsCellLink.vue';
import StatisticsHeader from './StatisticsHeader.vue';
import UsageTimeline from './UsageTimeline.vue';

const {t} = useLocalize();
const store = useIssueStatisticsStore({});
</script>
