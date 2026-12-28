import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import StatisticsDownloadModal from './StatisticsDownloadModal.vue';

/** What the panels to download statistics have in common: the days, the filters and the timeline */
export function useDownloadModal(period) {
	const {t} = useLocalize();
	const {openSideModal} = useModal();

	/**
	 * @param {Object} options
	 * @param {string} options.description
	 * @param {Array} [options.filters] - `{label, value}`, from useSubmissionFilters()
	 * @param {string} [options.searchPhrase]
	 * @param {Array} options.files - For StatisticsDownloadModal
	 */
	function openDownloadModal({description, filters = [], searchPhrase, files}) {
		openSideModal(StatisticsDownloadModal, {
			description,
			parameters: [
				{label: t('stats.dateRange'), value: describeRange(period.range)},
				...filters,
				...(searchPhrase
					? [{label: t('common.searchPhrase'), value: searchPhrase}]
					: []),
			],
			files,
		});
	}

	function describeRange({startDate, endDate}) {
		if (startDate && endDate) {
			return t('stats.downloadReport.betweenDates', {
				startDate,
				endDate,
			});
		}
		if (startDate) {
			return t('stats.dateRange.sinceDate', {date: startDate});
		}
		return endDate
			? t('stats.dateRange.untilDate', {date: endDate})
			: t('stats.dateRange.allDates');
	}

	/** @param {string} type - What is counted, for people */
	function getTimelineFile({path, query, type}) {
		const interval = period.interval;
		return {
			title: t('stats.timeline'),
			description: t('stats.timeline.downloadReport.description', {
				type: type.toLowerCase(),
				interval: (interval === 'day'
					? t('common.day')
					: t('common.month')
				).toLowerCase(),
			}),
			button: t('stats.timeline.downloadReport.downloadTimeline'),
			path,
			query: {...query, interval},
		};
	}

	return {openDownloadModal, getTimelineFile};
}
