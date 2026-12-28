/**
 * Days are written as in the API, 2026-12-31. A range can be open at either
 * side: '' as the start or the end.
 */

/** Why a range cannot be used, or null. For the messages see DateRange.vue. */
export function findDateRangeProblem({startDate, endDate}, {min, max} = {}) {
	const dates = [startDate, endDate].filter(Boolean);

	if (dates.some((date) => !/^\d{4}-\d{2}-\d{2}$/.test(date))) {
		return 'format';
	}
	if (dates.some((date) => !isDay(date))) {
		return 'missing';
	}
	if (startDate && endDate && startDate > endDate) {
		return 'order';
	}
	if (min && startDate && startDate < min) {
		return 'tooEarly';
	}
	if (max && dates.some((date) => date > max)) {
		return 'tooLate';
	}
	return null;
}

/** There is no 31 February, although JavaScript makes a day of March of it. */
function isDay(date) {
	const day = new Date(`${date}T00:00:00Z`);
	return !isNaN(day) && day.toISOString().startsWith(date);
}
