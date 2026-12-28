import {computed, reactive} from 'vue';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {useSessionStore} from '@/stores/sessionStore';
import {getIntervals, getToday} from './statisticsPeriod.js';

/**
 * The days that the statistics are about, and whether they are shown by day or
 * by month, kept in the address: `?startDate=2026-01-01&endDate=&interval=month`.
 * An empty date leaves the range open. Without both it is the first of the ranges.
 *
 * @param {Function} getRanges - Of statisticsPeriod.js
 */
export function useStatisticsPeriod(getRanges) {
	const {getValues, setFilters} = useRouteFilters();
	const today = getToday(useSessionStore().owner.timeZone);
	const ranges = getRanges(today);

	const range = computed(() => {
		const [startDate] = getValues('startDate');
		const [endDate] = getValues('endDate');
		return startDate === undefined && endDate === undefined
			? ranges[0]
			: {startDate: startDate ?? '', endDate: endDate ?? ''};
	});
	const intervals = computed(() => getIntervals(range.value, today));
	const interval = computed(() => {
		const [wanted] = getValues('interval');
		return intervals.value.includes(wanted) ? wanted : intervals.value[0];
	});

	/** For the API */
	const query = computed(() => {
		const {startDate, endDate} = range.value;
		return {...(startDate && {startDate}), ...(endDate && {endDate})};
	});

	return reactive({
		ranges,
		range,
		intervals,
		interval,
		query,
		setRange: (startDate, endDate) => setFilters({startDate, endDate}),
		setInterval: (interval) => setFilters({interval}),
	});
}
