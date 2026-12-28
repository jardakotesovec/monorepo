/**
 * The filters for reviewers, by what is known of their earlier reviews
 *
 * `toQuery` makes the parameters of the API from the value of the slider.
 */
export function getCandidateFilters(t) {
	const range = {
		component: 'FilterSliderMultirange',
		valueLabel: t('common.range'),
		moreThanLabel: t('common.moreThanOnly'),
		lessThanLabel: t('common.lessThanOnly'),
	};

	return [
		{
			param: 'rating',
			title: t('reviewer.list.filterRating'),
			value: 3,
			min: 1,
			max: 5,
			useStars: true,
			toQuery: (value) => ({ratingFrom: value}),
		},
		{
			param: 'completed',
			title: t('reviewer.list.completedReviews'),
			value: 10,
			min: 0,
			max: 20,
			valueLabel: t('common.moreThan'),
			toQuery: (value) => ({completedFrom: value}),
		},
		{
			...range,
			param: 'daysSinceAssigned',
			title: t('reviewer.list.daysSinceLastAssignmentDescription'),
			value: [0, 365],
			min: 0,
			max: 365,
			toQuery: ([from, to]) => ({
				daysSinceAssignedFrom: from,
				daysSinceAssignedTo: to,
			}),
		},
		{
			...range,
			param: 'active',
			title: t('reviewer.list.activeReviewsDescription'),
			value: [0, 20],
			min: 0,
			max: 20,
			toQuery: ([from, to]) => ({activeFrom: from, activeTo: to}),
		},
		{
			param: 'averageDays',
			title: t('reviewer.list.averageCompletion'),
			value: 75,
			min: 0,
			max: 75,
			valueLabel: t('common.lessThan'),
			toQuery: (value) => ({averageDaysTo: value}),
		},
	];
}

/**
 * @param {Array} filters - From getCandidateFilters()
 * @param {Object} active - The values of the filters that are on, by `param`
 */
export function toCandidateQuery(filters, active) {
	return Object.assign(
		{},
		...filters
			.filter(({param}) => param in active)
			.map(({param, toQuery}) => toQuery(active[param])),
	);
}

/** Days of the calendar since then: 0 today, 1 yesterday; null if there is no date */
export function getDaysSince(date, now = Date.now()) {
	const startOfDay = (time) => new Date(time).setHours(0, 0, 0, 0);
	return date
		? // A day has 23 or 25 hours when the clocks change.
			Math.max(0, Math.round((startOfDay(now) - startOfDay(date)) / 86400000))
		: null;
}
