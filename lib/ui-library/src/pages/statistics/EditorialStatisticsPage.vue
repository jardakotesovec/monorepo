<template>
	<h1 class="app__pageHeading">{{ t('stats.editorialActivity') }}</h1>
	<!-- Where there is only one stage, everything that is not over is in it. -->
	<section
		v-if="hasStages"
		class="editorialStatistics__stages mb-4 flex flex-wrap items-center gap-6 pe-4"
	>
		<div class="w-64">
			<DoughnutChart class="!h-64" :chart-data="chartData" />
		</div>
		<div>
			<h2 class="mb-8">
				<span class="block text-[3rem] font-bold leading-none">
					{{ totalActive }}
				</span>
				<span class="text-lg-normal">{{ t('stats.submissionsActive') }}</span>
			</h2>
			<dl class="flex flex-wrap gap-6">
				<div v-for="{stage, count} in activeByStage" :key="stage">
					<dd class="text-2xl-bold">{{ count }}</dd>
					<dt class="text-base-normal">
						<span
							class="me-1 inline-block h-2 w-2 rounded-full"
							:style="{background: StageColors[stage]}"
						></span>
						{{ getLabel(stage) }}
					</dt>
				</div>
			</dl>
		</div>
	</section>
	<header class="mb-4 flex flex-wrap items-center gap-3">
		<h2 class="me-auto text-xl-bold text-heading">{{ t('stats.trends') }}</h2>
		<StatisticsDateRange :period="period" />
		<PkpButton
			v-if="filters.filters.length"
			:is-active="filters.isOpen"
			:aria-expanded="filters.isOpen"
			aria-controls="statistics-filters"
			@click="filters.isOpen = !filters.isOpen"
		>
			<Icon icon="Filter" class="h-4 w-4" :inline="true" />
			{{ t('common.filter') }}
		</PkpButton>
		<PkpButton
			:is-disabled="isDownloading"
			@click="download('statistics/editorial', {query})"
		>
			{{ t('common.downloadReport') }}
		</PkpButton>
	</header>
	<StatisticsFilters
		id="statistics-filters"
		:is-open="filters.isOpen"
		:filters="filters.filters"
	>
		<PkpTable :aria-label="t('stats.trends')" :show-spinner="isLoading">
			<TableHeader>
				<TableColumn>{{ t('common.name') }}</TableColumn>
				<TableColumn>{{ rangeLabel }}</TableColumn>
				<TableColumn>{{ t('stats.total') }}</TableColumn>
			</TableHeader>
			<TableBody :empty-text="t('common.loading')">
				<TableRow v-for="row in rows" :key="row.key">
					<TableCell is-row-header>
						<span :class="{'ps-4': row.partOf}">{{ row.label }}</span>
						<Tooltip
							v-if="descriptions[row.key]"
							:label="t('stats.descriptionForStat', {stat: row.label})"
							:tooltip="descriptions[row.key]"
							icon-size="small"
						/>
					</TableCell>
					<TableCell>
						{{
							format(
								row,
								period.range.startDate || period.range.endDate
									? row.inPeriod
									: row.total,
							)
						}}
					</TableCell>
					<TableCell>
						{{
							row.averagePerYear === null || !row.total
								? format(row, row.total)
								: t('stats.countWithYearlyAverage', {
										count: format(row, row.total),
										average: row.averagePerYear,
									})
						}}
					</TableCell>
				</TableRow>
			</TableBody>
		</PkpTable>
	</StatisticsFilters>
</template>

<script setup>
import {computed, watch} from 'vue';
import {app} from '@/app/app.js';
import PkpButton from '@/components/Button/Button.vue';
import DoughnutChart from '@/components/Chart/DoughnutChart.vue';
import Icon from '@/components/Icon/Icon.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import Tooltip from '@/components/Tooltip/Tooltip.vue';
import {useDownload} from '@/composables/useDownload';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionFilters} from '@/composables/useSubmissionFilters.js';
import {useUrl} from '@/composables/useUrl';
import {getStages} from '@/utils/stages';
import StatisticsDateRange from './StatisticsDateRange.vue';
import StatisticsFilters from './StatisticsFilters.vue';
import {getEditorialRanges} from './statisticsPeriod.js';
import {useStatisticsPeriod} from './useStatisticsPeriod.js';

const {t} = useLocalize();
const {download, isDownloading} = useDownload();
const period = useStatisticsPeriod(getEditorialRanges);
// The numbers of the editors are known for sections, not for what else the application has.
const filters = useSubmissionFilters({
	sectionIds: app.statisticsFilters.sectionIds,
});

const query = computed(() => ({...period.query, ...filters.query}));
const {data, isLoading, fetch} = useFetch(
	useUrl('statistics/editorial').apiUrl,
	{query},
);
watch(
	() => JSON.stringify(query.value),
	() => fetch(),
	{immediate: true},
);

const rows = computed(() => data.value?.data.rows ?? []);
const activeByStage = computed(() => data.value?.data.activeByStage ?? []);
const totalActive = computed(() =>
	activeByStage.value.reduce((sum, {count}) => sum + count, 0),
);

/** As in the lists of submissions, where both reviews have one colour. A chart has to tell them apart. */
const StageColors = {
	submission: '#9b6ff8',
	internalReview: '#e05c14',
	review: '#e08914',
	copyediting: '#f66aaf',
	production: '#4ac7e2',
};
const hasStages = getStages().length > 1;
const getLabel = (name) => getStages().find(({stage}) => stage === name)?.label;
const chartData = computed(() => ({
	labels: activeByStage.value.map(({stage}) => getLabel(stage)),
	datasets: [
		{
			data: activeByStage.value.map(({count}) => count),
			backgroundColor: activeByStage.value.map(({stage}) => StageColors[stage]),
		},
	],
}));

const descriptions = {
	acceptanceRate: t('stats.description.acceptRejectRate'),
	declineRate: t('stats.description.acceptRejectRate'),
	daysToDecision: t('stats.description.daysToDecision'),
	submissionsSkipped: t('stats.description.submissionsSkipped'),
};

const rangeLabel = computed(() => {
	const {startDate, endDate} = period.range;
	return startDate || endDate
		? [startDate, endDate].join(' — ')
		: t('stats.dateRange.allDates');
});

/** Without a submission there is no share and no duration. */
function format({unit}, value) {
	if (value === null) {
		return '—';
	}
	return unit === 'share' ? `${Math.round(value * 100)}%` : String(value);
}
</script>

<style lang="less">
@import '../../styles/_import';

.editorialStatistics__stages {
	background: @bg-anchor;
	border-radius: @radius;
	color: #fff;
}
</style>
