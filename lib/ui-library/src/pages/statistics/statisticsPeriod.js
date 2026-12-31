import {DateTime} from 'luxon';
import {formatLongDate, getDateCurrentLocale} from '@/utils/dateUtils';
import {t} from '@/utils/i18n';

/** There was no OJS before, and the API takes no earlier day. */
export const FIRST_DAY = '2001-01-01';

const day = (date) => DateTime.fromISO(date, {zone: 'utc'});

/** The present day of the server, which can be another one than that of the browser */
export const getToday = (timeZone) =>
	DateTime.now().setZone(timeZone).toISODate();

/**
 * Ranges for the statistics of usage. The numbers of today are only there
 * tomorrow. The first one is shown at the beginning.
 */
export function getUsageRanges(today) {
	const yesterday = day(today).minus({days: 1});
	const last = (duration) => ({
		startDate: yesterday.minus(duration).plus({days: 1}).toISODate(),
		endDate: yesterday.toISODate(),
	});

	return [
		{label: t('stats.dateRange.last30Days'), ...last({days: 30})},
		{label: t('stats.dateRange.last90Days'), ...last({days: 90})},
		{label: t('stats.dateRange.last12Months'), ...last({months: 12})},
		{label: t('stats.dateRange.allDates'), startDate: '', endDate: ''},
	];
}

/** Ranges for the work of the editors, in which today counts */
export function getEditorialRanges(today) {
	const now = day(today);
	const year = (offset) => now.minus({years: offset}).startOf('year');

	return [
		{
			label: t('stats.dateRange.last90Days'),
			startDate: now.minus({days: 89}).toISODate(),
			endDate: today,
		},
		{
			label: t('stats.dateRange.thisYear'),
			startDate: year(0).toISODate(),
			endDate: today,
		},
		{
			label: t('stats.dateRange.lastYear'),
			startDate: year(1).toISODate(),
			endDate: year(1).endOf('year').toISODate(),
		},
		{
			label: t('stats.dateRange.lastTwoYears'),
			startDate: year(2).toISODate(),
			endDate: year(1).endOf('year').toISODate(),
		},
		{label: t('stats.dateRange.allDates'), startDate: '', endDate: ''},
	];
}

/**
 * By what the numbers of a range can be shown: days get too many, and a month
 * is no line. One of them is always possible, and the first is the usual one.
 *
 * @returns {Array<'day'|'month'>}
 */
export function getIntervals({startDate, endDate}, today) {
	if (!startDate) {
		return ['month'];
	}
	const end = endDate ? day(endDate) : day(today).minus({days: 1});
	const days = end.diff(day(startDate), 'days').days + 1;

	return [days <= 91 && 'day', days > 31 && 'month'].filter(Boolean);
}

/** A day or a month of a timeline from the API, 2026-12-31 or 2026-12, for people */
export function getTimelineLabel(date) {
	return date.length > 7
		? formatLongDate(date)
		: day(date)
				.setLocale(getDateCurrentLocale())
				.toLocaleString({month: 'long', year: 'numeric'});
}
