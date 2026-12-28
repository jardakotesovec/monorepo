import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {localize} from '@/utils/i18n';
import {getUsageRanges} from './statisticsPeriod.js';
import {useDownloadModal} from './useDownloadModal.js';
import {useStatisticsList} from './useStatisticsList.js';
import {useStatisticsPeriod} from './useStatisticsPeriod.js';
import {useSubmissionFilters} from './useSubmissionFilters.js';

/** How often articles were read. Plugins can add columns with `getColumns`. */
export const usePublicationStatisticsStore = defineComponentStore(
	'publicationStatistics',
	() => {
		const {t} = useLocalize();
		const {getValues} = useRouteFilters();
		const extender = useExtender();
		const fns = extender.addFns({getColumns});

		const period = useStatisticsPeriod(getUsageRanges);
		const filters = useSubmissionFilters(['sectionIds', 'issueIds']);
		const limits = computed(() => ({
			...period.query,
			...filters.query,
		}));
		const list = useStatisticsList('statistics/publications', limits);
		const {openDownloadModal, getTimelineFile} = useDownloadModal(period);

		const types = [
			{value: 'abstract', label: t('stats.publications.abstracts')},
			{value: 'galley', label: t('submission.files')},
		];
		const type = computed(() =>
			getValues('type')[0] === 'galley' ? 'galley' : 'abstract',
		);

		function getColumns({hasJats}) {
			const number = (header, name, sortedBy) => ({
				header,
				sortedBy,
				props: {getText: ({views}) => String(views[name])},
			});
			return [
				{
					header: t('common.title'),
					component: 'StatisticsCellLink',
					props: {getHtml: ({title}) => localize(title)},
				},
				number(t('submission.abstractViews'), 'abstract'),
				number(t('stats.fileViews'), 'galleys'),
				number(t('stats.pdf'), 'pdf'),
				number(t('stats.html'), 'html'),
				number(t('common.other'), 'other'),
				hasJats && number(t('stats.jats'), 'jats'),
				number(t('stats.total'), 'total', 'views'),
			].filter(Boolean);
		}
		/** Few journals show articles from their JATS files. */
		const columns = computed(() =>
			fns.getColumns({
				hasJats: list.items.value.some(({views}) => views.jats > 0),
			}),
		);

		function download() {
			const {places} = list.meta.value;
			const query = list.listQuery.value;
			openDownloadModal({
				description: t('stats.publications.downloadReport.description'),
				filters: filters.descriptions,
				searchPhrase: list.searchPhrase.value,
				files: [
					{
						title: t('common.publications'),
						description: t(
							'stats.publications.downloadReport.downloadSubmissions.description',
						),
						button: t('stats.publications.downloadReport.downloadSubmissions'),
						path: 'statistics/publications',
						query,
					},
					{
						title: t('submission.files'),
						description: t(
							'stats.publications.downloadReport.downloadFiles.description',
						),
						button: t('stats.publications.downloadReport.downloadFiles'),
						path: 'statistics/publications/files',
						query,
					},
					getTimelineFile({
						path: 'statistics/publications/timeline',
						query: {...query, type: type.value},
						type:
							type.value === 'galley' ? t('stats.downloads') : t('stats.views'),
					}),
					places && {
						title: t('common.geographic'),
						description: t(
							'stats.publications.downloadReport.downloadGeographic.description',
						),
						button: t('stats.publications.downloadReport.downloadGeographic'),
						path: {
							country: 'statistics/publications/countries',
							region: 'statistics/publications/regions',
							city: 'statistics/publications/cities',
						}[places],
						query,
						note: t('stats.geographic.ccAttribution'),
						noteLabel: t('stats.geographic.tooltip.label'),
					},
				].filter(Boolean),
			});
		}

		return {
			period,
			filters,
			types,
			type,
			...list,
			columns,
			download,
			extender,
		};
	},
);
