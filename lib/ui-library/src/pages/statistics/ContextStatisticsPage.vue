<template>
	<StatisticsHeader :title="t('context.context')" :period="period" />
	<UsageTimeline
		path="statistics/context/timeline"
		:query="period.query"
		:period="period"
		:title="t('stats.views')"
		:caption="t('stats.views.timelineInterval')"
		:value-label="t('stats.views')"
		@loaded="({total}) => (views = total)"
	/>
	<ItemTable
		:label="t('stats.views')"
		:items="[{id: context.id, url: context.url, name: context.name, views}]"
		:columns="[
			{
				header: t('common.title'),
				component: 'StatisticsCellLink',
				props: {getHtml: ({name}) => escapeHtml(name)},
			},
			{
				header: t('stats.total'),
				props: {getText: () => String(views ?? '')},
			},
		]"
		:cells="{StatisticsCellLink}"
	>
		<template #top-controls>
			<Tooltip
				:tooltip="t('stats.context.tooltip.text')"
				:label="t('stats.context.tooltip.label')"
			/>
			<PkpButton @click="openDownload">
				{{ t('common.downloadReport') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import {ref} from 'vue';
import {storeToRefs} from 'pinia';
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Tooltip from '@/components/Tooltip/Tooltip.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {escapeHtml} from '@/utils/html';
import StatisticsCellLink from './StatisticsCellLink.vue';
import StatisticsHeader from './StatisticsHeader.vue';
import {getUsageRanges} from './statisticsPeriod.js';
import UsageTimeline from './UsageTimeline.vue';
import {useDownloadModal} from './useDownloadModal.js';
import {useStatisticsPeriod} from './useStatisticsPeriod.js';

const {t} = useLocalize();
const {context} = storeToRefs(useSessionStore());
const period = useStatisticsPeriod(getUsageRanges);
const {openDownloadModal, getTimelineFile} = useDownloadModal(period);
/** All views in these days */
const views = ref(null);

function openDownload() {
	openDownloadModal({
		description: t('stats.context.downloadReport.description'),
		files: [
			{
				title: t('context.context'),
				description: t(
					'stats.context.downloadReport.downloadContext.description',
				),
				button: t('stats.context.downloadReport.downloadContext'),
				path: 'statistics/context',
				query: period.query,
			},
			getTimelineFile({
				path: 'statistics/context/timeline',
				query: period.query,
				type: t('stats.views'),
			}),
		],
	});
}
</script>
