import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {escapeHtml} from '@/utils/html';
import {getUsageRanges} from './statisticsPeriod.js';
import {useDownloadModal} from './useDownloadModal.js';
import {useStatisticsList} from './useStatisticsList.js';
import {useStatisticsPeriod} from './useStatisticsPeriod.js';

/** How often issues were opened. Plugins can add columns with `getColumns`. */
export const useIssueStatisticsStore = defineComponentStore(
	'issueStatistics',
	() => {
		const {t} = useLocalize();
		const {getValues} = useRouteFilters();
		const extender = useExtender();
		const fns = extender.addFns({getColumns});

		const period = useStatisticsPeriod(getUsageRanges);
		const limits = computed(() => period.query);
		const list = useStatisticsList('statistics/issues', limits);
		const {openDownloadModal, getTimelineFile} = useDownloadModal(period);

		const types = [
			{value: 'contents', label: t('stats.views')},
			{value: 'galley', label: t('stats.downloads')},
		];
		const type = computed(() =>
			getValues('type')[0] === 'galley' ? 'galley' : 'contents',
		);

		function getColumns() {
			return [
				{
					header: t('issue.issue'),
					component: 'StatisticsCellLink',
					props: {getHtml: ({identification}) => escapeHtml(identification)},
				},
				{
					header: t('stats.views'),
					props: {getText: ({views}) => String(views.contents)},
				},
				{
					header: t('stats.downloads'),
					props: {getText: ({views}) => String(views.galleys)},
				},
				{
					header: t('stats.total'),
					sortedBy: 'views',
					props: {getText: ({views}) => String(views.total)},
				},
			];
		}

		function download() {
			const query = list.listQuery.value;
			openDownloadModal({
				description: t('stats.issues.downloadReport.description'),
				searchPhrase: list.searchPhrase.value,
				files: [
					{
						title: t('issue.issues'),
						description: t(
							'stats.issues.downloadReport.downloadIssues.description',
						),
						button: t('stats.issues.downloadReport.downloadIssues'),
						path: 'statistics/issues',
						query,
					},
					getTimelineFile({
						path: 'statistics/issues/timeline',
						query: {...query, type: type.value},
						type: types.find(({value}) => value === type.value).label,
					}),
				],
			});
		}

		return {
			period,
			types,
			type,
			...list,
			columns: computed(() => fns.getColumns()),
			download,
			extender,
		};
	},
);
