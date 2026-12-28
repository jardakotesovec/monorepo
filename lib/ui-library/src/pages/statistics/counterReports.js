import {DateTime} from 'luxon';

/** Months from one day to another, the newest first: 2026-02 */
export function getMonths(startDate, endDate) {
	const months = [];
	let month = DateTime.fromISO(endDate, {zone: 'utc'}).startOf('month');
	const first = DateTime.fromISO(startDate, {zone: 'utc'}).startOf('month');
	while (month >= first) {
		months.push(month.toFormat('yyyy-MM'));
		month = month.minus({months: 1});
	}
	return months;
}

/**
 * The options of a COUNTER report as parameters of the standard. Lists are
 * written with a line between the values, and what is not limited is left out.
 */
export function toCounterQuery({
	customer_id,
	begin_date,
	end_date,
	metric_type = [],
	attributes_to_show = [],
	yop = '',
	item_id = '',
	include_parent_details,
	exclude_monthly_details,
}) {
	return Object.fromEntries(
		Object.entries({
			customer_id,
			begin_date,
			end_date,
			metric_type: metric_type.join('|'),
			attributes_to_show: attributes_to_show.join('|'),
			yop: yop.replace(/\s+/g, ''),
			item_id: String(item_id).trim(),
			include_parent_details: include_parent_details ? 'True' : '',
			granularity: exclude_monthly_details ? 'Totals' : '',
		}).filter(([, value]) => value !== ''),
	);
}
