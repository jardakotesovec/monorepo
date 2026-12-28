import {describe, expect, it} from 'vitest';
import {getMonths, toCounterQuery} from './counterReports.js';

describe('getMonths', () => {
	it('starts with the last one', () => {
		expect(getMonths('2025-12-01', '2026-02-28')).toEqual([
			'2026-02',
			'2026-01',
			'2025-12',
		]);
	});
});

describe('toCounterQuery', () => {
	const dates = {
		customer_id: 0,
		begin_date: '2026-01',
		end_date: '2026-02',
	};

	it('leaves out what is not limited', () => {
		expect(
			toCounterQuery({
				...dates,
				metric_type: [],
				yop: '',
				item_id: '',
				include_parent_details: false,
			}),
		).toEqual(dates);
	});

	it('writes lists as the standard wants them', () => {
		expect(
			toCounterQuery({
				...dates,
				metric_type: ['Total_Item_Requests', 'Unique_Item_Requests'],
				attributes_to_show: ['YOP'],
				yop: '2024 | 2025-2026',
				item_id: ' 7',
				include_parent_details: true,
				exclude_monthly_details: true,
			}),
		).toEqual({
			...dates,
			metric_type: 'Total_Item_Requests|Unique_Item_Requests',
			attributes_to_show: 'YOP',
			yop: '2024|2025-2026',
			item_id: '7',
			include_parent_details: 'True',
			granularity: 'Totals',
		});
	});
});
